<?php

declare(strict_types=1);

namespace App\Form;

use App\DTO\SearchQuery\PokemonFilters;
use App\Enum\EvolutionStage;
use App\Enum\PokemonGeneration;
use App\Enum\PokemonImageEnum;
use App\Enum\PokemonRarity;
use App\Enum\PokemonTypeCount;
use App\Enum\PokemonTypeEnum;
use App\Enum\TypeMatchMode;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * 検索条件のフォーム。GET で送り、条件を URL のクエリ文字列（例：?type=fire&height_min=1&weight_max=10）に載せる。
 * フォーム名を空にして、パラメーター名を項目名そのものにしている。パラメーターの一覧は docs/仕様/ポケモン検索.md にある。
 *
 * @extends AbstractType<array<string, mixed>>
 */
class SearchPokemonType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => '名前',
                'required' => false,
            ])
            ->add('type', EnumType::class, [
                'label' => 'タイプ1',
                'class' => PokemonTypeEnum::class,
                'required' => false,
            ])
            ->add('type2', EnumType::class, [
                'label' => 'タイプ2',
                'class' => PokemonTypeEnum::class,
                'required' => false,
            ])
            ->add('type_mode', EnumType::class, [
                'label' => '2つのタイプ',
                'class' => TypeMatchMode::class,
                'choice_label' => static fn (TypeMatchMode $mode) => $mode === TypeMatchMode::両方 ? '両方を持つ' : 'どちらかを持つ',
                'empty_data' => TypeMatchMode::両方->value,
            ])
        ;

        foreach ([
            'generation' => ['初登場の世代', PokemonGeneration::class],
            'type_count' => ['タイプの数', PokemonTypeCount::class],
            'rarity' => ['伝説・幻', PokemonRarity::class],
            'evolution' => ['進化', EvolutionStage::class],
        ] as $field => [$label, $class]) {
            $builder->add($field, EnumType::class, [
                'label' => $label,
                'class' => $class,
                'required' => false,
            ]);
        }

        foreach (PokemonFilters::RANGES as $key => $label) {
            $decimal = in_array($key, PokemonFilters::DECIMAL_RANGES, true);
            foreach (['min' => '以上', 'max' => '以下'] as $bound => $suffix) {
                $builder->add($key . '_' . $bound, $decimal ? NumberType::class : IntegerType::class, [
                    'label' => $label . '（' . $suffix . '）',
                    'required' => false,
                    'attr' => ['min' => 0, 'step' => $decimal ? '0.1' : '1', 'inputmode' => $decimal ? 'decimal' : 'numeric'],
                    'invalid_message' => $decimal ? '数値を入力してください。' : '整数を入力してください。',
                ] + ($decimal ? ['html5' => true] : []));
            }
        }

        $builder
            ->add('image', EnumType::class, [
                'label' => '表示画像',
                'class' => PokemonImageEnum::class,
                // URL に image がなければ、デフォルトの画像で表示する
                'empty_data' => PokemonImageEnum::デフォルト->value,
            ])
            // ページ番号は URL からだけ受け取り、フォームには表示しない。条件を変えて検索すると 1 ページ目に戻る
            ->add('page', IntegerType::class, [
                'required' => false,
                'invalid_message' => 'ページ番号が正しくありません。',
            ])
        ;

        $builder->addEventListener(FormEvents::PRE_SUBMIT, $this->rejectTooManyDecimals(...));
        $builder->addEventListener(FormEvents::POST_SUBMIT, $this->validateRanges(...));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'method' => 'GET',
            // 検索は何も変更しないので、CSRF トークンを URL に入れない
            'csrf_protection' => false,
            // 共有された URL に付いた余計なパラメーター（utm_source など）は無視する
            'allow_extra_fields' => true,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return '';
    }

    /**
     * 身長・体重は小数第1位まで。NumberType は黙って丸めるので、丸める前の値を確かめる。
     */
    private function rejectTooManyDecimals(FormEvent $event): void
    {
        $data = $event->getData();
        if (!is_array($data)) {
            return;
        }

        foreach (PokemonFilters::DECIMAL_RANGES as $key) {
            foreach (['min', 'max'] as $bound) {
                $value = $data[$key . '_' . $bound] ?? null;
                if (is_string($value) && preg_match('/\.\d{2,}\z/', $value) === 1) {
                    $event->getForm()->addError(new FormError(PokemonFilters::RANGES[$key] . '：小数第1位まで入力できます。'));
                }
            }
        }
    }

    private function validateRanges(FormEvent $event): void
    {
        $form = $event->getForm();
        foreach (PokemonFilters::RANGES as $key => $label) {
            $min = $this->numberIn($form->get($key . '_min'));
            $max = $this->numberIn($form->get($key . '_max'));
            if ($min !== null && $max !== null && $min > $max) {
                $form->get($key . '_max')->addError(new FormError('下限以上の値を入力してください。'));
            }
        }

        $page = $form->get('page')->getData();
        if (is_int($page) && $page < 1) {
            $form->get('page')->addError(new FormError('ページ番号は1以上です。'));
        }
    }

    /**
     * 0 未満の値にはエラーを付けて null を返す。
     *
     * @param FormInterface<mixed> $field
     */
    private function numberIn(FormInterface $field): int|float|null
    {
        $value = $field->getData();
        if (!is_int($value) && !is_float($value)) {
            return null;
        }

        if ($value < 0 || !is_finite((float) $value)) {
            $field->addError(new FormError('0以上の数値を入力してください。'));

            return null;
        }

        return $value;
    }
}

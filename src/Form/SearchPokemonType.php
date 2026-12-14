<?php

declare(strict_types=1);

namespace App\Form;

use App\Enum\PokemonImageEnum;
use App\Enum\PokemonTypeEnum;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * 検索条件のフォーム。GET で送り、条件を URL のクエリ文字列（例：?name=pikachu&type=electric&image=Home）に載せる。
 * フォーム名を空にして、パラメーター名を項目名そのものにしている。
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
                'label' => 'タイプ',
                'class' => PokemonTypeEnum::class,
                'required' => false,
            ])
            ->add('image', EnumType::class, [
                'label' => '表示画像',
                'class' => PokemonImageEnum::class,
                // URL に image がなければ、デフォルトの画像で表示する
                'empty_data' => PokemonImageEnum::デフォルト->value,
            ])
        ;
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
}

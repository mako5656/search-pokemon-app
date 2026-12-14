<?php

declare(strict_types=1);

namespace App\Controller;

use App\DTO\SearchResult\PokemonSearchPage;
use App\Exception\PokeApiException;
use App\Form\SearchPokemonType;
use App\UseCase\SearchPokemonInput;
use App\UseCase\SearchPokemonUseCase;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class SearchPokemonController extends AbstractController
{
    public function __construct(
        private readonly SearchPokemonUseCase $searchPokemonUseCase,
    ) {
    }

    #[Route('/search_pokemon', name: 'search_pokemon')]
    public function index(Request $request): Response
    {
        $form = $this->createForm(SearchPokemonType::class);
        $form->handleRequest($request);

        $result = null;
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $result = $this->searchPokemonUseCase->execute(
                    SearchPokemonInput::fromFormData($form->getData())
                );
                $this->addFlashForResult($result);
            } catch (PokeApiException) {
                $this->addFlash('error', 'PokeAPI からデータを取得できませんでした。時間をおいて、もう一度検索してください。');
            }
        }

        return $this->render('search_pokemon/index.html.twig', [
            'form' => $form->createView(),
            'result' => $result,
        ]);
    }

    private function addFlashForResult(PokemonSearchPage $result): void
    {
        if ($result->total === 0) {
            $this->addFlash('error', 'ポケモンが見つかりませんでした。');

            return;
        }

        $this->addFlash('success', 'ポケモンが見つかりました！');
    }
}

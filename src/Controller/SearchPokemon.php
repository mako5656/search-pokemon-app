<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\PokeApiException;
use App\Form\SearchPokemonType;
use App\Repository\ListInfoPokemon;
use App\UseCase\SearchPokemonInput;
use App\UseCase\SearchPokemonUseCase;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class SearchPokemon extends AbstractController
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

        $listInfoPokemon = new ListInfoPokemon();
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $listInfoPokemon = $this->searchPokemonUseCase->execute(
                    SearchPokemonInput::fromFormData($form->getData())
                );
                $this->addFlashForResult($listInfoPokemon);
            } catch (PokeApiException) {
                $this->addFlash('error', 'PokeAPI からデータを取得できませんでした。時間をおいて、もう一度検索してください。');
            }
        }

        return $this->render('search_pokemon/index.html.twig', [
            'form' => $form->createView(),
            'name' => $listInfoPokemon->getName(),
            'image' => $listInfoPokemon->getImage(),
            'typeColor' => $listInfoPokemon->getTypeColor(),
            'count' => count($listInfoPokemon->getId()),
        ]);
    }

    private function addFlashForResult(ListInfoPokemon $listInfoPokemon): void
    {
        if ($listInfoPokemon->getId() === []) {
            $this->addFlash('error', 'ポケモンが見つかりませんでした。');

            return;
        }

        $this->addFlash('success', 'ポケモンが見つかりました！');
    }
}

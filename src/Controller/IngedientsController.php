<?php

namespace App\Controller;

use App\Dto\IngredientDto;
use App\Form\IngredientsType;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Request as HttpFoundationRequest;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\HttpExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;


final class IngedientsController extends AbstractController
{

    private const INGREDIENTS_ENDPOINT = '/ingredients';

    public function __construct(private HttpClientInterface $httpClient) {}

    // Afficher tous les ingedients disponibles dans la Base des données
    #[Route('/ingredients', name: 'Afficher_Ingedients')]
    #[IsGranted('ROLE_USER')]
    public function index(
        PaginatorInterface $paginator,
        HttpFoundationRequest $request
    ): Response {
        
        $items = $this->fetchIngredients();

        $ingrediens = $paginator->paginate(
            $items,
            $request->query->getInt('page', 1),
            10
        );
        return $this->render('pages/ingredients/index.html.twig', [
            'ingrediens' => $ingrediens
        ]);
    }

    // Ajouter un ingedient
    #[Route('/ingredients/ajouter', name: 'Ajouter_Ingedient', methods: ['GET', 'POST'])]
    public function new(
        Request $request
    ): Response {
        // Création de formulaire
        $mesingredients = new IngredientDto();
        $form = $this->createForm(IngredientsType::class, $mesingredients);

        // Recupération des données du formulaire
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            /** @var IngredientDto $mesingredients */
            $mesingredients = $form->getData();

            $payload = [
                'name' => $mesingredients->getName(),
                'price' => (float) $mesingredients->getPrice(),
            ];

            $response = $this->performRequest('POST', '', ['json' => $payload]);

            if (null === $response) {
                return $this->render('pages/ingredients/new.html.twig', [
                    'form' => $form->createView()
                ]);
            }

            // Message flash
            $this->addFlash('success', 'Un Ingédient a été enregistré avec succès !');

            return $this->redirectToRoute('Ajouter_Ingedient');
        }

        return $this->render(
            'pages/ingredients/new.html.twig',
            [
                'form' => $form->createView()
            ]
        );
    }

    // Modifier un ingedientù
    #[Route('/ingrediens/update/{id}', name: 'update', methods: ['GET', 'POST'])]
    public function edit(
        int $id,
        Request $request
    ): Response {
        $existing = $this->fetchIngredient($id);

        if (!$existing) {
            $this->addFlash('danger', "L'ingrédient demandé est introuvable côté API.");

            return $this->redirectToRoute('Afficher_Ingedients');
        }

        $form = $this->createForm(IngredientsType::class, $existing, [
            'submit_label' => 'Modifier un Ingrédient',
        ]);

        // Recupération des données du formulaire
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            /** @var IngredientDto $ingrediens */
            $ingrediens = $form->getData();

            $payload = [
                'name' => $ingrediens->getName(),
                'price' => (float) $ingrediens->getPrice(),
            ];

            $response = $this->performRequest('PUT', (string) $id, ['json' => $payload]);

            if (null === $response) {
                return $this->render(
                    "pages/ingredients/update.html.twig",
                    ['form' => $form->createView()]
                );
            }

            // Message flash
            $this->addFlash('success', 'Votre Ingédient a été Modifier avec Succès !');

            return $this->redirectToRoute('Afficher_Ingedients');
        }

        return $this->render(
            "pages/ingredients/update.html.twig",
            ['form' => $form->createView()]
        );
    }

    //  Suppression d'un ingredient
    #[Route('/ingrediens/suppression/{id}', name: 'delete', methods: ['GET', 'POST'])]
    public function delete(
        int $id
    ): Response {
        $response = $this->performRequest('DELETE', (string) $id);

        if (null === $response) {
            return $this->redirectToRoute('Afficher_Ingedients');
        }

        $this->addFlash('success', 'Votre Ingédient a été Supprimé avec Succès !');

        return $this->redirectToRoute('Afficher_Ingedients');
    }

    /**
     * @return IngredientDto[]
     */
    private function fetchIngredients(): array
    {
        $response = $this->performRequest('GET');

        if (null === $response) {
            return [];
        }

        try {
            $payload = $response->toArray();
        } catch (DecodingExceptionInterface $exception) {
            $this->addFlash('danger', "Réponse JSON invalide reçue depuis l'API des ingrédients.");

            return [];
        }

        return array_map([$this, 'hydrateIngredient'], $payload);
    }

    private function fetchIngredient(int $id): ?IngredientDto
    {
        $response = $this->performRequest('GET', (string) $id);

        if (null === $response) {
            return null;
        }

        try {
            $payload = $response->toArray();
        } catch (DecodingExceptionInterface $exception) {
            $this->addFlash('danger', "Réponse JSON invalide reçue depuis l'API des ingrédients.");

            return null;
        }

        return $this->hydrateIngredient($payload);
    }

    private function hydrateIngredient(array $payload): IngredientDto
    {
        $dto = new IngredientDto();
        $dto->setId($payload['id'] ?? null);
        $dto->setName($payload['name'] ?? '');
        $dto->setPrice((float) ($payload['price'] ?? 0));

        if (!empty($payload['createdAt'])) {
            try {
                $dto->setCreatedAt(new \DateTimeImmutable($payload['createdAt']));
            } catch (\Exception) {
                $dto->setCreatedAt(new \DateTimeImmutable());
            }
        } else {
            $dto->setCreatedAt(new \DateTimeImmutable());
        }

        return $dto;
    }

    private function buildUrl(string $suffix = ''): string
    {
        $envBaseUrl = $_ENV['NEST_API_BASE_URL'] ?? $_SERVER['NEST_API_BASE_URL'] ?? 'http://localhost:3000';
        $baseUrl = rtrim((string) $envBaseUrl, '/');
        $endpoint = self::INGREDIENTS_ENDPOINT . ('' !== $suffix ? '/' . ltrim($suffix, '/') : '');

        return $baseUrl . $endpoint;
    }

    private function performRequest(string $method, string $suffix = '', array $options = []): ?ResponseInterface
    {
        $url = $this->buildUrl($suffix);

        try {
            $response = $this->httpClient->request($method, $url, $options);
            $response->getStatusCode();

            return $response;
        } catch (HttpExceptionInterface $exception) {
            $this->addFlash('danger', sprintf(
                'API %s %s : %s',
                $method,
                $url,
                $this->formatApiError($exception->getResponse())
            ));
        } catch (TransportExceptionInterface $exception) {
            $this->addFlash('danger', sprintf(
                "Impossible de contacter l'API des ingrédients (appel %s %s).",
                $method,
                $url
            ));
        }

        return null;
    }

    private function formatApiError(?ResponseInterface $response): string
    {
        if (null === $response) {
            return 'erreur réseau';
        }

        $status = $response->getStatusCode();

        try {
            $content = $response->getContent(false);
        } catch (TransportExceptionInterface) {
            return sprintf('code %d – réponse illisible', $status);
        }

        $decoded = json_decode($content, true);
        if (JSON_ERROR_NONE === json_last_error() && is_array($decoded)) {
            $message = $decoded['message'] ?? $decoded['error'] ?? $decoded['detail'] ?? null;

            if (is_array($message)) {
                $message = implode(' | ', array_map(static fn($value) => is_scalar($value) ? (string) $value : json_encode($value), $message));
            }

            if (is_string($message) && '' !== trim($message)) {
                return sprintf('code %d – %s', $status, $message);
            }
        }

        $content = trim($content);

        return sprintf('code %d – %s', $status, '' !== $content ? $content : 'réponse vide');
    }
}

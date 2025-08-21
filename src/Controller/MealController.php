<?php

declare(strict_types=1);

namespace App\Controller;

use App\Agent\VirtualDietitianAssistant;
use App\Entity\Meal;
use App\Exception\CannotMatchMeal;
use App\Form\MealRefinementType;
use App\Form\MealType;
use App\Model\AnsweredQuestion;
use App\Model\RangeQuestion;
use App\Repository\MealRepository;
use Doctrine\ORM\EntityManagerInterface;
use JsonException;
use Psr\Clock\ClockInterface;
use Symfony\AI\Agent\Exception\ExceptionInterface;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Factory\UlidFactory;
use function array_map;
use function count;
use function ini_set;

#[Route('/meals')]
class MealController extends AbstractController
{
    public function __construct(
        private readonly VirtualDietitianAssistant $assistant,
        private readonly EntityManagerInterface    $entityManager,
        private readonly UlidFactory               $ulidFactory,
        private readonly ClockInterface            $clock,
        private readonly MealRepository            $mealRepository,
    )
    {
    }

    /**
     * @throws ExceptionInterface
     * @throws JsonException
     */
    #[Route('/new')]
    public function new(Request $request): Response
    {
        $form = $this->createForm(MealType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $mealContent = $form->get('meal')->getData();

            try {
                $result = $this->assistant->assess($mealContent);

                $meal = new Meal(
                    $this->ulidFactory->create()->toString(),
                    $result->guessedCalories,
                    $mealContent,
                    $result->name,
                    $this->clock->now(),
                    array_map(
                        fn(RangeQuestion $question): array => $question->toArray(),
                        $result->questions,
                    ),
                );

                $this->entityManager->persist($meal);
                $this->entityManager->flush();

                return $this->redirectToRoute('app_meal_edit', ['meal' => $meal->getId()]);
            } catch (CannotMatchMeal) {
                $form->get('meal')->addError(new FormError('Unrecognised Meal'));
            }
        }

        return $this->render('meal/new.html.twig', ['form' => $form]);
    }

    /**
     * @throws CannotMatchMeal
     * @throws ExceptionInterface
     * @throws JsonException
     */
    #[Route('/{meal}/edit')]
    public function edit(Request $request, Meal $meal): Response
    {
        $questions = $meal->getQuestions();

        $form = $this->createForm(
            MealRefinementType::class,
            [
                'eatenAt' => $meal->getEatenAt(),
            ],
            [
                'questions' => $questions,
            ],
        );
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $answeredQuestions = [];
            foreach ($questions as $index => $question) {
                $answeredQuestions[] = new AnsweredQuestion($question, (string)$form->get('question' . $index)->getData());
            }

            $result = $this->assistant->assess($meal->getOriginalPrompt(), $answeredQuestions);

            $meal->setName($result->name);
            $meal->setCalories($result->guessedCalories);
            $meal->setEatenAt($form->get('eatenAt')->getData());

            $this->entityManager->persist($meal);
            $this->entityManager->flush();

            return $this->redirectToRoute('app_meal_list');
        }

        return $this->render('meal/edit.html.twig', ['form' => $form]);
    }

    #[Route(name: 'app_meal_list')]
    public function list(): Response
    {
        $meals = $this->mealRepository->getMealsGroupedByDay();

        return $this->render('meal/list.html.twig', ['meals' => $meals]);
    }
}

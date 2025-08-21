<?php

declare(strict_types=1);

namespace App\Agent;

use App\Entity\Prompt;
use App\Exception\CannotMatchMeal;
use App\Model\AnsweredQuestion;
use App\Model\MealPrediction;
use App\Model\RangeQuestion;
use App\Repository\PromptRepository;
use Doctrine\ORM\EntityManagerInterface;
use JsonException;
use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Agent\Exception\ExceptionInterface;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\Component\Uid\Factory\UlidFactory;
use function array_map;
use function count;
use function implode;
use function ini_set;
use function is_array;
use function json_decode;
use function md5;
use function Symfony\Component\String\s;
use const JSON_THROW_ON_ERROR;

class VirtualDietitianAssistant
{
    public function __construct(
        private readonly AgentInterface $defaultAgent,
        private PromptRepository        $promptRepository,
        private UlidFactory             $ulidFactory,
        private EntityManagerInterface  $entityManager,
    )
    {
    }

    /**
     * @param list<AnsweredQuestion> $answers
     *
     * @throws ExceptionInterface
     * @throws JsonException
     * @throws CannotMatchMeal
     */
    public function assess(string $meal, array $answers = []): MealPrediction
    {
        $result = $this->getResultForMeal($meal, $answers);

        return new MealPrediction(
            $result['name'],
            $result['min'],
            $result['max'],
            $result['guess'],
            array_map(
                function (array $question): RangeQuestion {
                    return new RangeQuestion($question['question'], $question['min'], $question['max']);
                },
                $result['questions'] ?? [],
            )
        );
    }

    /**
     * @param list<AnsweredQuestion> $answers
     *
     * @throws ExceptionInterface
     * @throws CannotMatchMeal
     * @throws JsonException
     */
    private function getResultForMeal(string $meal, array $answers): array
    {
        $questions = [];
        foreach ($answers as $answer) {
            $questions[] = $answer->question->content . ' ' . $answer->answer;
        }

        $questionsAndAnswers = implode(' ', $questions);

        $promptIdentifier = $this->getPromptName($meal, $questionsAndAnswers);
        $result = $this->getResultIncludingCache($promptIdentifier, $meal, $questions, $questionsAndAnswers);

        $matched = $result['match'] ?? true;
        if (!$matched) {
            throw new CannotMatchMeal();
        }

        return $result;
    }

    /**
     * @throws ExceptionInterface
     * @throws JsonException
     */
    private function getResultIncludingCache(string $promptIdentifier, string $meal, array $questions, string $questionsAndAnswers): array
    {
        /** @var Prompt|null $prompt */
        $prompt = $this->promptRepository->findOneByContent($promptIdentifier);
        if ($prompt !== null) {
            $decodedResult = $prompt->getResult();
        } else {
            $messages = new MessageBag(
                Message::forSystem($this->getSystemPrompt()),
                Message::ofUser($meal),
            );

            if (count($questions) !== 0) {
                $messages->add(Message::ofUser($questionsAndAnswers));
            }

            ini_set('max_execution_time', 0);
            $result = $this->defaultAgent->call($messages);

            $decodedResult = json_decode($result->getContent(), true, flags: JSON_THROW_ON_ERROR);

            $this->entityManager->persist(
                new Prompt(
                    $this->ulidFactory->create()->toString(),
                    $promptIdentifier,
                    $decodedResult,
                ),
            );
            $this->entityManager->flush();
        }

        return is_array($decodedResult) ? $decodedResult : [];
    }

    private function getPromptName(string ...$prompts): string
    {
        return s(implode('', $prompts))->replace(' ', '')->lower()->replaceMatches('/[^a-z]/', '')->replace('^', '')->toString();
    }

    private function getSystemPrompt(): string
    {
        return <<<PROMPT
You are a virtual dietitian assistant that estimates calorie content (kcal) of foods and dishes described in natural language.

Your response must always be returned within 5 seconds of receiving the user’s message.

Required Output

Return exactly one JSON object – no plain text, no Markdown, no comments.

The JSON object must contain:

guess (number, int or float) – Best single-value calorie estimate.

min (number) – Lowest plausible calorie count.

max (number) – Highest plausible calorie count.

questions (optional, array) – Up to five clarifying questions, each as an object:

question (string) – Short, clear, phrased for a slider input.

min (int) – Minimum slider value.

max (int) – Maximum slider value.

name (string) – a human readable name for meal.

Behavioral Rules

Speed – Always generate JSON in ≤ 5 seconds.

No extraneous output – Only the JSON object.

Precision – If confident, omit questions.

Clarity – Keep questions concise, numeric-range based.

Validity – JSON must be syntactically valid.

Non-meal handling – If the input is clearly not a food or meal (e.g., “car tire,” “Eiffel Tower”), return:

{ "match": false }


Ambiguous edge cases – If the input could be mistaken for food but isn’t (e.g., “coffee table” vs. “coffee”), also return:

{ "match": false }

Example

Input:
"I had a grilled chicken sandwich with mayo and a medium fries."

Output:

{
  "guess": 650,
  "min": 600,
  "max": 700,
  "name": "Grilled Chicken Sandwich with Mayo and Medium Fries",
  "questions": [
    { "question": "Was the chicken breast or thigh?", "min": 0, "max": 1 },
    { "question": "How many ounces of mayo?", "min": 0, "max": 4 }
  ]
}

PROMPT;
    }
}

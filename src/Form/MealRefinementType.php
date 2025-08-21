<?php

declare(strict_types=1);

namespace App\Form;

use App\Model\RangeQuestion;
use DateTimeImmutable;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use function array_combine;
use function range;

class MealRefinementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add(
            'eatenAt',
            DateTimeType::class,
            [
                'label' => 'When did you eat this?',
                'input' => 'datetime_immutable',
            ],
        );

        /**
         * @var RangeQuestion $question
         */
        foreach ($options['questions'] as $index => $question) {
            $builder->add(
                'question' . $index,
                ChoiceType::class,
                [
                    'choices' => array_combine(
                        range($question->min, $question->max),
                        range($question->min, $question->max),
                    ),
                    'label' => $question->content,
                ],
            );

        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('questions')->setAllowedTypes('questions', [RangeQuestion::class . '[]']);
    }
}

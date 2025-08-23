<?php

namespace App\Form;

use App\Entity\Book;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert; 


class BookType extends AbstractType
{
    public function buildForm(FormBuilderInterface $b, array $opts): void
    {
        $b
        ->add('title', TextType::class, [
            'constraints' => [
                new Assert\NotBlank(message: 'Vyplň název.'),
                new Assert\Length(max: 255, maxMessage: 'Název může mít nejvýše {{ limit }} znaků.'),
            ],
            'attr' => [
                'maxlength' => 255,
                'autofocus' => true,
            ],
        ])

        ->add('author', TextType::class, [
            'constraints' => [
                new Assert\NotBlank(message: 'Vyplň autora.'),
                new Assert\Length(max: 255, maxMessage: 'Autor může mít nejvýše {{ limit }} znaků.'),
            ],
            'attr' => ['maxlength' => 255],
        ])

        ->add('year', IntegerType::class, [
            'required' => false,
            'constraints' => [
                new Assert\Range(
                    min: 0, max: 2100,
                    notInRangeMessage: 'Rok musí být mezi {{ min }} a {{ max }}.'
                ),
            ],
            'empty_data' => '',
            'attr' => ['min' => 0, 'max' => 2100],
        ])

        ->add('description', TextareaType::class, [
            'required' => false,
            'constraints' => [
                new Assert\Length(max: 3000, maxMessage: 'Popis může mít nejvýše {{ limit }} znaků.'),
            ],
            'attr' => ['rows' => 6, 'maxlength' => 3000],
        ])

        ->add('rating', NumberType::class, [
            'required' => false,
            'scale' => 1,
            'html5' => true,
            'constraints' => [
                new Assert\Range(
                    min: 0, max: 5,
                    notInRangeMessage: 'Hodnocení musí být mezi 0 a 5.'
                ),
            ],
            'attr' => ['min' => 0, 'max' => 5, 'step' => 0.1],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Book::class,
            // pokud budeš chtít speciální skupiny validace:
            // 'validation_groups' => ['Default'],
        ]);
    }
}

?>
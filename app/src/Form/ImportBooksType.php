<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Constraints\File;

class ImportBooksType extends AbstractType
{
    public function buildForm(FormBuilderInterface $b, array $opts): void
    {
        $b->add('jsonFile', FileType::class, [
            'label' => 'Soubor JSON',
            'mapped' => false,
            'required' => true,
            'constraints' => [
                new Assert\NotBlank(message: 'Vyber JSON soubor.'),
                new File(
                    maxSize: '5M',
                    mimeTypes: ['application/json', 'text/json', 'application/octet-stream'],
                    mimeTypesMessage: 'Nahraj platný JSON.'
                ),
            ],
            'attr' => ['accept' => '.json,application/json'],
        ]);
    }
}

?>
<?php

namespace App\Controller;

use App\Repository\BookRepository;
use App\Entity\Book;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class BookController extends AbstractController
{
    #[Route('/books', name: 'book_index')]
    public function index(BookRepository $repo): Response
    {
        return $this->render('book/index.html.twig', [
            'books' => $repo->findAllOrdered(),
        ]);
    }

    #[Route('/books/{id}', name: 'book_show', requirements: ['id' => '\d+'])]
    public function show(Book $book): Response
    {
        return $this->render('book/show.html.twig', [
            'book' => $book,
        ]);
    }

    #[Route('/books/print', name: 'book_print')]
    public function print(BookRepository $repo): Response
    {
        return $this->render('book/print.html.twig', [
            'books' => $repo->findAllOrdered(),
        ]);
    }
}
?>
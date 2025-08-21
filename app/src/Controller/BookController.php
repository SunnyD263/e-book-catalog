<?php

namespace App\Controller;
use App\Repository\BookRepository;
use App\Entity\Book;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class BookController extends AbstractController
{
    #[Route('/books', name: 'book_index')]
    public function index(BookRepository $repo): Response
    {
        $books = $repo->findAllOrdered(); // viz tvůj BookRepository
        return $this->render('book/index.html.twig', [
            'books' => $books,
        ]);
    }
}

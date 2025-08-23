<?php
namespace App\Controller;

use App\Entity\Book;
use App\Form\BookType;
use App\Form\ImportBooksType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/admin')]
class AdminController extends AbstractController
{
    #[Route('/login', name: 'admin_login', methods: ['GET','POST'])]
    public function login(
        Request $req,
        #[Autowire('%env(APP_ADMIN_PASSWORD)%')] string $adminPassword
    ): Response {
        $session = $req->getSession();

        if ($session->get('admin')) {
            return $this->redirectToRoute('admin_dashboard', [], Response::HTTP_SEE_OTHER);
        }

        if ($req->isMethod('POST')) {
            $pwd  = (string) $req->request->get('password', '');
            $next = (string) ($req->request->get('next', $req->query->get('next', '')));

            if (hash_equals($adminPassword, $pwd)) {
                $session->migrate(true);
                $session->set('admin', true);

                if ($next && str_starts_with($next, '/admin')) {
                    return $this->redirect($next, Response::HTTP_SEE_OTHER);
                }

                return $this->redirectToRoute('admin_dashboard', [], Response::HTTP_SEE_OTHER);
            }

            return $this->render('admin/login.html.twig', [
                'error' => 'Neplatné heslo.',
            ], new Response('', Response::HTTP_UNPROCESSABLE_ENTITY));
        }

        return $this->render('admin/login.html.twig', ['error' => null]);
    }

    #[Route('', name: 'admin_dashboard', methods: ['GET'])]
    public function dashboard(Request $req): Response
    {
        if ($resp = $this->requireAdmin($req)) { return $resp; }
        return $this->render('admin/dashboard.html.twig');
    }

    #[Route('/logout', name: 'admin_logout', methods: ['POST','GET'])]
    public function logout(Request $req): Response
    {
        $req->getSession()->remove('admin');
        return $this->redirectToRoute('book_index', [], Response::HTTP_SEE_OTHER);
    }

    // === SEZNAM KNIH V ADMINU ===
    #[Route('/books', name: 'admin_book_index', methods: ['GET'])]
    public function list(Request $req, EntityManagerInterface $em): Response
    {
        if ($resp = $this->requireAdmin($req)) { return $resp; }

        $books = $em->getRepository(Book::class)->findBy([], ['title' => 'ASC']);

        return $this->render('admin/book_list.html.twig', [
            'books' => $books,
        ]);
    }

    // === NOVÁ KNIHA ===
    #[Route('/books/new', name: 'admin_book_new', methods: ['GET','POST'])]
    public function new(Request $req, EntityManagerInterface $em): Response
    {
        if ($resp = $this->requireAdmin($req)) { return $resp; }

        $book = new Book();
        $form = $this->createForm(BookType::class, $book);
        $form->handleRequest($req);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($book);
            $em->flush();
            $this->addFlash('success', 'Kniha přidána.');
            return $this->redirectToRoute('admin_book_index', [], Response::HTTP_SEE_OTHER);
        }

        $status = $form->isSubmitted() && !$form->isValid() ? Response::HTTP_UNPROCESSABLE_ENTITY : 200;

        return $this->render('admin/new.html.twig', [
            'form' => $form->createView(),
        ], new Response('', $status));
    }

    // === UPRAVIT KNIHU ===
    #[Route('/books/{id}/edit', name: 'admin_book_edit', requirements: ['id' => '\d+'], methods: ['GET','POST'])]
    public function edit(Request $req, Book $book, EntityManagerInterface $em): Response
    {
        if ($resp = $this->requireAdmin($req)) { return $resp; }

        $form = $this->createForm(BookType::class, $book);
        $form->handleRequest($req);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Změny uloženy.');
            return $this->redirectToRoute('admin_book_index', [], Response::HTTP_SEE_OTHER);
        }

        $status = $form->isSubmitted() && !$form->isValid() ? Response::HTTP_UNPROCESSABLE_ENTITY : 200;

        return $this->render('admin/edit.html.twig', [
            'form' => $form->createView(),
            'book' => $book,
        ], new Response('', $status));
    }

    // === SMAZAT KNIHU ===
    #[Route('/books/{id}/delete', name: 'admin_book_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $req, Book $book, EntityManagerInterface $em): Response
    {
        if ($resp = $this->requireAdmin($req)) { return $resp; }

        if (!$this->isCsrfTokenValid('delete_book_'.$book->getId(), $req->request->get('_token'))) {
            $this->addFlash('error', 'Neplatný CSRF token.');
            return $this->redirectToRoute('admin_book_index', [], Response::HTTP_SEE_OTHER);
        }

        $em->remove($book);
        $em->flush();
        $this->addFlash('success', 'Kniha smazána.');
        return $this->redirectToRoute('admin_book_index', [], Response::HTTP_SEE_OTHER);
    }

    // === IMPORT Z JSON ===
    #[Route('/import', name: 'admin_import', methods: ['GET','POST'])]
    public function import(
        Request $req,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): Response {
        if ($resp = $this->requireAdmin($req)) { return $resp; }

        $form = $this->createForm(ImportBooksType::class);
        $form->handleRequest($req);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $file */
            $file = $form->get('jsonFile')->getData();
            if (!$file) {
                $this->addFlash('error', 'Soubor nebyl nahrán.');
                return $this->render('admin/import.html.twig', [
                    'form' => $form->createView(),
                    'errors' => [],
                ], new Response('', Response::HTTP_UNPROCESSABLE_ENTITY));
            }

            $raw  = @file_get_contents($file->getPathname());
            $data = json_decode($raw, true);

            if (json_last_error() !== JSON_ERROR_NONE || !\is_array($data)) {
                return $this->render('admin/import.html.twig', [
                    'form' => $form->createView(),
                    'errors' => ['Soubor není platný JSON.'],
                ], new Response('', Response::HTTP_UNPROCESSABLE_ENTITY));
            }

            $rows = isset($data['books']) && \is_array($data['books']) ? $data['books'] : $data;

            $errors = [];
            $ok = 0;

            foreach ($rows as $i => $row) {
                if (!\is_array($row)) {
                    $errors[] = 'Řádek #'.($i+1).': položka není objekt.';
                    continue;
                }

                $book = new Book();
                $book->setTitle((string)($row['title'] ?? ''));
                $book->setAuthor((string)($row['author'] ?? ''));
                $book->setYear(isset($row['year']) && $row['year'] !== '' ? (int)$row['year'] : null);
                $book->setDescription(isset($row['description']) ? (string)$row['description'] : null);
                $book->setRating(isset($row['rating']) && $row['rating'] !== '' ? (float)$row['rating'] : null);

                $violations = $validator->validate($book);
                if (\count($violations) > 0) {
                    $msg = 'Řádek #'.($i+1).': ';
                    foreach ($violations as $v) {
                        $msg .= $v->getPropertyPath().' – '.$v->getMessage().'; ';
                    }
                    $errors[] = rtrim($msg, '; ');
                    continue;
                }

                $em->persist($book);
                $ok++;
            }

            if ($ok > 0) {
                $em->flush();
            }

            if ($errors) {
                if ($ok > 0) {
                    $this->addFlash('warning', "Načteno: $ok, chyb: ".\count($errors).".");
                }
                return $this->render('admin/import.html.twig', [
                    'form' => $form->createView(),
                    'errors' => $errors,
                ], new Response('', Response::HTTP_UNPROCESSABLE_ENTITY));
            }

            $this->addFlash('success', "Importováno $ok knih.");
            return $this->redirectToRoute('admin_book_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/import.html.twig', [
            'form' => $form->createView(),
            'errors' => [],
        ]);
    }

    /**
     * Pokud není admin přihlášen, přesměruje na login a přidá ?next=…
     */
    private function requireAdmin(Request $req): ?Response
    {
        if (!$req->getSession()->get('admin')) {
            return $this->redirectToRoute('admin_login', [
                'next' => $req->getPathInfo(),
            ], Response::HTTP_SEE_OTHER);
        }
        return null;
    }
}

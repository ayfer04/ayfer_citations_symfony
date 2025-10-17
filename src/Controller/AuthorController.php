<?php

namespace App\Controller;

use App\Entity\Author;
use App\Form\AuthorType;
use App\Repository\AuthorRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\HttpFoundation\File\Exception\FileException;

final class AuthorController extends AbstractController
{
    #[Route('/', name: 'home')]
    public function home(Request $request, AuthorRepository $repository): Response
    {
        $authors = $repository->findAll();
        return $this->render('author/index.html.twig', [
            'authors'=> $authors,
        ]);
    }

    #[Route('/auteurs', name: 'author.index')]
    public function index(Request $request, AuthorRepository $repository): Response
    {
        $authors = $repository->findAll();
        return $this->render('author/index.html.twig', [
            'authors'=> $authors,
        ]);
    }

    #[Route('/auteurs/{slug}-{id}', name: 'author.show', requirements:['id' => '\d+','slug' => '[a-z0-9-]+'])]
    public function show(Request $request, string $slug, int $id, AuthorRepository $repository): Response
    {
        $author = $repository->find($id);
        if ($author->getSlug() !== $slug) {
            return $this->redirectToRoute('author.show', ['slug'=> $author->getSlug(), 'id'=> $author->getId()]);
        }
        return $this->render('author/show.html.twig', [
            'author'=> $author,
        ]);
    }

    #[Route('/auteurs/{id}/edit', name: 'author.edit', methods: ['GET', 'POST'] )]
    public function edit( Author $author, Request $request, EntityManagerInterface $em, SluggerInterface $slugger): Response {
        $oldImage = $author->getImage(); // garde l’ancienne valeur

        $form = $this->createForm(AuthorType::class, $author);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            $imageFile = $form->get('imageFile')->getData();

            if ($imageFile) {
                $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();

                try {
                    $imageFile->move(
                        $this->getParameter('authors_images_directory'),
                        $newFilename
                    );
                } catch (FileException $e) {
                    $this->addFlash('error', 'Erreur lors de l’upload de l’image.');
                    return $this->redirectToRoute('author.edit', ['id' => $author->getId()]);
                }

                if ($oldImage) {
                    $oldPath = $this->getParameter('authors_images_directory').'/'.$oldImage;
                    if (is_file($oldPath)) {
                        @unlink($oldPath);
                    }
                }

                $author->setImage($newFilename);
            } else {
                $author->setImage($oldImage);
            }

            $em->flush();
            $this->addFlash('success','L\'auteur a bien été modifé');
            return $this->redirectToRoute('author.index');
        }

        return $this->render('author/edit.html.twig', [
            'author'=> $author,
            'form'=> $form
        ]);
    }

    #[Route('/auteurs/create', name: 'author.create', methods: ['GET', 'POST'])]
    public function create(Request $request,EntityManagerInterface $em,SluggerInterface $slugger): Response 
    {
        $author = new Author();
        $form = $this->createForm(AuthorType::class, $author);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('imageFile')->getData();

            if ($imageFile) {
                $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();

                try {
                    $imageFile->move(
                        $this->getParameter('authors_images_directory'),
                        $newFilename
                    );
                } catch (FileException $e) {
                    $this->addFlash('error', 'Erreur lors de l’upload de l’image.');
                }
                $author->setImage($newFilename);
            }

            $em->persist($author);
            $em->flush();
            $this->addFlash('success','L\'auteur a bien été créé');
            return $this->redirectToRoute('author.index');
        }

        return $this->render('author/create.html.twig', [
            'form'=> $form
        ]);
    }

    #[Route('/auteurs/{id}', name: 'author.delete', methods: ['DELETE'] )]
    public function remove(Author $author, EntityManagerInterface $em): Response
    {
        if ($author->getImage()) {
            $path = $this->getParameter('authors_images_directory').'/'.$author->getImage();
            if (is_file($path)) {
                @unlink($path);
            }
        }

        $em->remove($author);
        $em->flush();
        $this->addFlash('success','L\'auteur a ben été supprimé');
        return $this->redirectToRoute('author.index');
    }
}

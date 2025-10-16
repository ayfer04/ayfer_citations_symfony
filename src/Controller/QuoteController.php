<?php

namespace App\Controller;

use App\Entity\Quote;
use App\Form\QuoteType;
use App\Repository\QuoteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class QuoteController extends AbstractController
{
    #[Route('/citations', name: 'quote.index')]
    public function index(Request $request, QuoteRepository $repository): Response
    {
        $quotes = $repository->findAll();
        return $this->render('quote/index.html.twig', [
            'quotes'=> $quotes,
        ]);
    }

    #[Route('/citations/{slug}-{id}', name: 'quote.show', requirements:['id' => '\d+','slug' => '[a-z0-9-]+'])]
    public function show(Request $request, string $slug, int $id, QuoteRepository $repository): Response
    {
        $quote = $repository->find($id);
        if ($quote->getSlug() !== $slug) {
            return $this->redirectToRoute('quote.show', ['slug'=> $quote->getSlug(), 'id'=> $quote->getId()]);
        }
        return $this->render('quote/show.html.twig', [
            'quote'=> $quote,
        ]);
    }

    #[Route('/citations/{id}/edit', name: 'quote.edit', methods: ['GET', 'POST'] )]
    public function edit(Quote $quote, Request $request, EntityManagerInterface $em)
    {
        $form = $this->createForm(QuoteType::class, $quote);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success','La citation a bien été modifiée');
            return $this->redirectToRoute('quote.index');
        }
        return $this->render('quote/edit.html.twig', [
            'quote'=> $quote,
            'form'=> $form
        ]);
    }

    #[Route('/citations/create', name: 'quote.create')]
    public function create(Request $request, EntityManagerInterface $em)
    {
        $quote = new Quote();
        $form = $this->createForm(QuoteType::class, $quote);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($quote);
            $em->flush();
            $this->addFlash('success','La citation a bien été créée');
            return $this->redirectToRoute('quote.index');
        }
        return $this->render('quote/create.html.twig', [
            'form'=> $form
        ]);
    }

    #[Route('/citations/{id}', name: 'quote.delete', methods: ['DELETE'] )]
    public function remove(Quote $quote, EntityManagerInterface $em)
    {
        $em->remove($quote);
        $em->flush();
        $this->addFlash('success','La citation a ben été supprimée');
        return $this->redirectToRoute('quote.index');
    }
}

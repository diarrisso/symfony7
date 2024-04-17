<?php

namespace App\Controller\Admin;

use App\Entity\Recipe;
use App\Form\RecipeType;
use App\Repository\RecipeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Vich\UploaderBundle\Templating\Helper\UploaderHelper;

#[Route('/admin/recipes', name: 'admin.recipe.')]
#[IsGranted('ROLE_ADMIN')]
class RecipeController extends AbstractController
{
    #[Route('/', name: 'index' )]
    public function index( RecipeRepository $recipeRepository, Request $request ): Response
    {
        $page = $request->query->getInt('page', 1);
        $limit = 2;
        $recipes = $recipeRepository->paginateRecipe($page, $limit);
        $maxPage = ceil($recipes->getTotalItemCount() / $limit );

        return $this->render('admin/recipe/index.html.twig', [
            'recipes' => $recipes,
            'maxPage' => $maxPage,
            'page' => $page
        ]);
    }
   /* #[Route('/recipe/{slug}-{id}', name: 'recipe.show', requirements: ['slug' => '[a-z0-9-]+', 'id' => '\d+'] )]
    public function show( Request $request, string $slug, int $id, RecipeRepository $recipeRepository): Response
    {

        $recipe = $recipeRepository->find($id);
        if ($recipe->getSlug() !== $slug) {
            return $this->redirectToRoute('recipe.show', [
                'id' => $recipe->getId(),
                'slug' => $recipe->getSlug(),
            ], 301);
        }
        return $this->render('recipe/show.html.twig', [
           'recipe' => $recipe,
        ]);

    }*/

    #[Route('/create', name: 'create')]
    public  function create( Request $request, EntityManagerInterface $em): Response
    {
        $recipe = new Recipe();
        $form = $this->createForm(RecipeType::class, $recipe);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($recipe);
            $em->flush();
            $this->addFlash('success', 'Recipe has be created');

            return $this->redirectToRoute('admin.recipe.index');
        }

        return $this->render('admin//recipe/create.html.twig', [
           'form' => $form
        ]);
    }

    #[Route('/{id}', name: 'edit', requirements: ['id' => Requirement::DIGITS] , methods: ['POST', 'GET'])]
    public function edit( Recipe $recipe, Request $request, EntityManagerInterface $em, UploaderHelper $helper ): Response
    {
        //dd($helper->asset($recipe, 'thumbnailFile'));
        $form = $this->createForm(RecipeType::class, $recipe);
        $form->handleRequest($request);
        if ($form->isSubmitted() &&  $form->isValid()) {
           /* /** @var  UploadedFile $file */
            /*$file = $form->get('thumbnailFile')->getData();
            $filename = $recipe->getId() . '.' . $file->getClientOriginalExtension();
            $file->move($this->getParameter('kernel.project_dir') . '/public/recipes/images', $filename);
            $recipe->setThumbnail($filename);*/
            $em->flush();
            $this->addFlash('success', 'the recipe was well edit');

            return  $this->redirectToRoute('admin.recipe.index');
        }

        return  $this->render('admin/recipe/edit.html.twig', [
           'recipe' => $recipe,
           'form' => $form
        ]);
    }

    #[Route('/{id}', name: 'delete', requirements: ['id' => Requirement::DIGITS], methods: ['DELETE'])]
    public function removeRecipe(Recipe $recipe, EntityManagerInterface $em): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        $em->remove($recipe);
        $em->flush();
        $this->addFlash('success', 'the recipe was well deleted ');
        return $this->redirectToRoute('admin.recipe.index');
    }
}



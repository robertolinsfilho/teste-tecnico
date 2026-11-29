<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class LoginController extends AbstractController
{
    #[Route('/', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('consulta');
        }

        return $this->render('security/login.html.twig', [
            'ultimo_usuario' => $authenticationUtils->getLastUsername(),
            'erro' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    #[Route('/sair', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('Esta ação é interceptada pelo firewall.');
    }
}

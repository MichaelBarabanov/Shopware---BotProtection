<?php declare(strict_types=1);

namespace MichaBotProtection\Controller;

use MichaBotProtection\Service\AiThreatAnalyzer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route(defaults: ['_routeScope' => ['api']])]
class ThreatAnalysisController extends AbstractController
{
    public function __construct(
        private readonly AiThreatAnalyzer $threatAnalyzer
    ) {
    }

    #[Route(
        path: '/api/micha-bot-protection/analyze',
        name: 'api.action.micha.bot.protection.analyze',
        methods: ['POST']
    )]
    public function analyze(): JsonResponse
    {
        return new JsonResponse($this->threatAnalyzer->analyze());
    }
}

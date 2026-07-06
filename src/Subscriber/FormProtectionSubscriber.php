<?php declare(strict_types=1);

namespace MichaBotProtection\Subscriber;

use MichaBotProtection\Service\BlockedAttemptLogger;
use MichaBotProtection\Service\BotProtectionConfig;
use MichaBotProtection\Service\HoneypotValidator;
use MichaBotProtection\Service\RateLimiter;
use MichaBotProtection\Service\TimeValidator;
use Shopware\Core\PlatformRequest;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class FormProtectionSubscriber implements EventSubscriberInterface
{
    public const REASON_HONEYPOT = 'honeypot';
    public const REASON_TIME_VALIDATION = 'time_validation';
    public const REASON_RATE_LIMIT = 'rate_limit';

    /**
     * ajax: the storefront submits these via XHR and expects the
     * FormController JSON alert format. Non ajax routes get a flash
     * message and a redirect instead of a hard 403.
     *
     * @var array<string, array{endpoint: string, ajax: bool, redirectRoute: string|null}>
     */
    private const PROTECTED_ROUTES = [
        'frontend.form.contact.send' => [
            'endpoint' => 'contact_form',
            'ajax' => true,
            'redirectRoute' => null,
        ],
        'frontend.form.newsletter.register.handle' => [
            'endpoint' => 'newsletter',
            'ajax' => true,
            'redirectRoute' => null,
        ],
        'frontend.account.login' => [
            'endpoint' => 'login',
            'ajax' => false,
            'redirectRoute' => 'frontend.account.login.page',
        ],
        'frontend.account.register.save' => [
            'endpoint' => 'register',
            'ajax' => false,
            'redirectRoute' => 'frontend.account.register.page',
        ],
        'frontend.account.recover.request' => [
            'endpoint' => 'password_recovery',
            'ajax' => false,
            'redirectRoute' => 'frontend.account.recover.page',
        ],
    ];

    public function __construct(
        private readonly BotProtectionConfig $config,
        private readonly HoneypotValidator $honeypotValidator,
        private readonly TimeValidator $timeValidator,
        private readonly RateLimiter $rateLimiter,
        private readonly BlockedAttemptLogger $attemptLogger,
        private readonly RouterInterface $router,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        // after routing (priority 32), before the controller is called
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 10],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (!$request->isMethod(Request::METHOD_POST)) {
            return;
        }

        $route = (string) $request->attributes->get('_route', '');
        $routeConfig = self::PROTECTED_ROUTES[$route] ?? null;
        if ($routeConfig === null) {
            return;
        }

        $salesChannelId = $request->attributes->get(PlatformRequest::ATTRIBUTE_SALES_CHANNEL_ID);
        $salesChannelId = \is_string($salesChannelId) ? $salesChannelId : null;

        $reason = $this->detect($request, $routeConfig['endpoint'], $salesChannelId);
        if ($reason === null) {
            return;
        }

        $this->attemptLogger->log(
            $routeConfig['endpoint'],
            $reason,
            $request->getClientIp(),
            $request->hasSession() ? $request->getSession()->getId() : null,
            $request->headers->get('User-Agent')
        );

        $event->setResponse($this->createBlockResponse($request, $routeConfig, $reason));
    }

    private function detect(Request $request, string $endpoint, ?string $salesChannelId): ?string
    {
        if ($this->config->isHoneypotEnabled($salesChannelId) && $this->honeypotValidator->isFilled($request)) {
            return self::REASON_HONEYPOT;
        }

        if ($this->config->isTimeValidationEnabled($salesChannelId)) {
            $token = $request->request->get(TimeValidator::FIELD_NAME);
            $tooFast = $this->timeValidator->isSubmittedTooFast(
                \is_string($token) ? $token : null,
                $this->config->getMinFormSeconds($salesChannelId)
            );

            if ($tooFast) {
                return self::REASON_TIME_VALIDATION;
            }
        }

        if ($this->config->isRateLimitEnabled($salesChannelId)) {
            $limited = $this->rateLimiter->isLimited(
                $endpoint,
                $request->getClientIp() ?? 'unknown',
                $request->hasSession() ? $request->getSession()->getId() : '',
                $this->config->getRateLimit($endpoint, $salesChannelId),
                $this->config->getRateLimitWindowMinutes($salesChannelId) * 60
            );

            if ($limited) {
                return self::REASON_RATE_LIMIT;
            }
        }

        return null;
    }

    /**
     * @param array{endpoint: string, ajax: bool, redirectRoute: string|null} $routeConfig
     */
    private function createBlockResponse(Request $request, array $routeConfig, string $reason): Response
    {
        $message = $reason === self::REASON_RATE_LIMIT
            ? $this->translator->trans('michaBotProtection.blockedRateLimit')
            : $this->translator->trans('michaBotProtection.blockedGeneric');

        if ($routeConfig['ajax']) {
            // same shape the storefront FormAjaxSubmit plugin expects from FormController
            $alertHtml = sprintf(
                '<div class="alert alert-danger" role="alert">%s</div>',
                htmlspecialchars($message, \ENT_QUOTES)
            );

            return new JsonResponse([
                [
                    'type' => 'danger',
                    'alert' => $alertHtml,
                ],
            ]);
        }

        if ($request->hasSession()) {
            $session = $request->getSession();
            if ($session instanceof FlashBagAwareSessionInterface) {
                $session->getFlashBag()->add('danger', $message);
            }
        }

        $redirectRoute = $routeConfig['redirectRoute'] ?? 'frontend.home.page';

        return new RedirectResponse($this->router->generate($redirectRoute));
    }
}

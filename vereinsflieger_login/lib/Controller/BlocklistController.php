<?php

/**
 * SPDX-FileCopyrightText: 2026 Vereinsflieger Login contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
declare(strict_types=1);

namespace OCA\VereinsfliegerLogin\Controller;

use OCA\VereinsfliegerLogin\Service\{IpBlocklistSettings, IpBlocklists, ValidationException};
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\JSONResponse;
use OCP\{IL10N, IRequest};

/** Native framework checks require admin access, completed 2FA and CSRF tokens. */
final class BlocklistController extends Controller
{
    public function __construct(IRequest $request, private IpBlocklistSettings $settings, private IpBlocklists $lists, private IL10N $l10n)
    {
        parent::__construct('vereinsflieger_login', $request);
    }

    public function status(): JSONResponse
    {
        return new JSONResponse(['settings' => $this->lists->status(), 'clientIp' => $this->request->getRemoteAddress()]);
    }

    public function save(array $settings = []): JSONResponse
    {
        try {
            $this->settings->save($settings);
            return new JSONResponse(['settings' => $this->lists->status(), 'message' => $this->l10n->t('IP protection settings saved.')]);
        } catch (ValidationException $e) {
            return new JSONResponse(['message' => $e->translated($this->l10n)], 400);
        } catch (\Throwable) {
            return new JSONResponse(['message' => $this->l10n->t('IP protection settings could not be saved. Please try again.')], 503);
        }
    }

    public function refresh(string $id = ''): JSONResponse
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $id) || !in_array($id, array_column($this->settings->read()['sources'], 'id'), true)) {
            return new JSONResponse(['message' => $this->l10n->t('Unknown list. Save the list first.')], 400);
        }
        try {
            $this->lists->refresh($id, true);
            return new JSONResponse(['settings' => $this->lists->status(), 'message' => $this->l10n->t('Download completed. Check the list status for the result.')]);
        } catch (\Throwable) {
            return new JSONResponse(['message' => $this->l10n->t('List refresh is busy or unavailable. Please try again.')], 503);
        }
    }

    public function test(string $ip = ''): JSONResponse
    {
        try {
            return new JSONResponse(['result' => $this->lists->test(trim($ip))]);
        } catch (\InvalidArgumentException) {
            return new JSONResponse(['message' => $this->l10n->t('Enter a valid IPv4 or IPv6 address.')], 400);
        } catch (\Throwable) {
            return new JSONResponse(['message' => $this->l10n->t('A stored list is unavailable. Check the list status and refresh it.')], 503);
        }
    }
}

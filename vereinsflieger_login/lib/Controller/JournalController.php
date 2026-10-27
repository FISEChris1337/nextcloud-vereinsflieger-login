<?php

/**
 * SPDX-FileCopyrightText: 2026 Vereinsflieger Login contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
declare(strict_types=1);

namespace OCA\VereinsfliegerLogin\Controller;

use OCA\VereinsfliegerLogin\Service\{LoginAudit, ValidationException};
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\JSONResponse;
use OCP\{IL10N, IRequest};

final class JournalController extends Controller
{
    public function __construct(IRequest $request, private LoginAudit $audit, private IL10N $l10n)
    {
        parent::__construct('vereinsflieger_login', $request);
    }

    public function page(int $before = 0, string $search = '', string $severity = ''): JSONResponse
    {
        try {
            return new JSONResponse(['settings' => $this->audit->settings()] + $this->audit->page($before, $search, $severity));
        } catch (ValidationException $e) {
            return new JSONResponse(['message' => $e->translated($this->l10n)], 400);
        } catch (\Throwable) {
            return new JSONResponse(['message' => $this->l10n->t('The app login log is unavailable. Native Nextcloud logging remains active.')], 503);
        }
    }

    public function save(bool $enabled = false, int $retentionDays = 14): JSONResponse
    {
        try {
            $this->audit->save($enabled, $retentionDays);
            return new JSONResponse(['settings' => $this->audit->settings(), 'message' => $this->l10n->t('App log settings saved. Native Nextcloud logging is unchanged.')]);
        } catch (ValidationException $e) {
            return new JSONResponse(['message' => $e->translated($this->l10n)], 400);
        }
    }
}

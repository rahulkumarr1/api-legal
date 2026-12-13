<?php

namespace App\Mail\Concerns;

/**
 * Builds the shared "Yearly Contract | Contract Number | CQ..." subject line.
 */
trait BuildsAgreementSubject
{
    protected function agreementSubject(): string
    {
        $kind = trim((string) ($this->details['contract_type'] ?? 'Contract'));
        $label = in_array($kind, ['', 'Contract'], true) ? 'Contract' : $kind.' Contract';

        return sprintf('%s | Contract Number | %s', $label, $this->details['agreement_no'] ?? 'N/A');
    }
}

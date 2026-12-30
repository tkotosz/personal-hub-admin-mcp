<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\AddBill\AddBill as AddBillUseCase;
use App\Application\Shared\Bills\BillInput;
use App\Presentation\Http\Mcp\Tool;

final class AddBill implements Tool
{
    public function name(): string
    {
        return 'add_bill';
    }

    public function description(): string
    {
        return 'Add a bill that has no PDF: a share of a shared cost written on a note, a bill on paper, a '
            . 'premium paid by transfer. It belongs to a property, or is the owner\'s own with personal true '
            . '(exactly one of them). Look with list_bills first: a repeat adds it a second time. A bill with '
            . 'a PDF is not added here: move the PDF to bills/import/ and it is read in by itself. A photo of '
            . 'the paper: get_upload_url, then move_file to bills/photos/<name>, then its id as fileId here. '
            . 'Nothing records that the owner paid it. Fix a mistake with correct_bill; only the owner deletes '
            . 'a bill, in Admin.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'propertyId' => BillsSchema::text('From get_billing_month.'),
                'personal' => ['type' => 'boolean'],
                'type' => BillsSchema::oneOf(BillInput::TYPES),
                'label' => BillsSchema::text('What it is for, as the owner would look for it, with the number of the '
                    . 'bill when it has one.'),
                'periodFrom' => BillsSchema::day('The first day of the usage period, not the day it was paid.'),
                'periodTo' => BillsSchema::day('Its last day.'),
                'amount' => ['minimum' => 0] + BillsSchema::amount('The owner\'s part, in whole units.'),
                'currency' => ['type' => 'string', 'pattern' => BillInput::CURRENCY_PATTERN, 'default' => 'HUF'],
                'fileId' => BillsSchema::text('Its photo, in bills/photos/.'),
            ],
            'required' => ['type', 'label', 'periodFrom', 'periodTo', 'amount'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['bill' => BillsSchema::wholeBill()],
            'required' => ['bill'],
        ];
    }

    public function readOnly(): bool
    {
        return false;
    }

    public function destructive(): bool
    {
        return false;
    }

    public function idempotent(): bool
    {
        return false;
    }

    public function operation(): string
    {
        return 'AddBill';
    }

    public function useCase(): string
    {
        return AddBillUseCase::class;
    }
}

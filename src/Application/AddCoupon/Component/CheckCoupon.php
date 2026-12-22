<?php

declare(strict_types=1);

namespace App\Application\AddCoupon\Component;

use App\Application\AddCoupon\Data\Coupon;
use App\Application\Shared\LocalDate;
use App\Application\Shared\MemoryFields;
use App\Domain\Input;
use App\Domain\Problem;
use DateTimeZone;
use Psr\Clock\ClockInterface;

use function Safe\preg_match;

/** The coupon as it was read off the paper, checked: a coupon that is over is refused. */
final readonly class CheckCoupon
{
    public const array FORMATS = ['code128', 'ean13', 'qr'];
    public const int MAX_STORE = 60;
    public const int MAX_GIVES = 200;
    public const int MAX_BARCODE = 500;
    public const int MAX_CONDITIONS = 2000;

    public function __construct(private ClockInterface $clock, private DateTimeZone $zone)
    {
    }

    public function __invoke(Input $input): Coupon|Problem
    {
        $data = $input->data;
        $store = MemoryFields::text($data['store'] ?? null, 'store', self::MAX_STORE);
        if ($store instanceof Problem) {
            return $store;
        }
        $gives = MemoryFields::text($data['gives'] ?? null, 'gives', self::MAX_GIVES);
        if ($gives instanceof Problem) {
            return $gives;
        }
        $today = $this->clock->now()->setTimezone($this->zone)->format('Y-m-d');
        $from = $data['validFrom'] ?? $today;
        $to = $data['validTo'] ?? null;
        if (!LocalDate::valid($from) || !LocalDate::valid($to)) {
            return new Problem('invalid_input', 'validFrom and validTo must be days as YYYY-MM-DD.');
        }
        if ($to < $from) {
            return new Problem('invalid_input', "The coupon would end ($to) before it starts ($from). Read the days "
                . 'again.');
        }
        if ($to < $today) {
            return new Problem('invalid_input', "The coupon is over: its last day was $to.");
        }
        $properties = self::properties($data);
        if ($properties instanceof Problem) {
            return $properties;
        }
        $conditions = isset($data['conditions'])
            ? MemoryFields::text($data['conditions'], 'conditions', self::MAX_CONDITIONS)
            : null;
        if ($conditions instanceof Problem) {
            return $conditions;
        }

        return new Coupon(trim($store), trim($store) . ': ' . trim($gives), $from, $to, $properties, $conditions);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>|Problem
     */
    private static function properties(array $data): array|Problem
    {
        $properties = [];
        if (isset($data['barcode']) || isset($data['barcodeFormat'])) {
            $barcode = MemoryFields::text($data['barcode'] ?? null, 'barcode', self::MAX_BARCODE);
            if ($barcode instanceof Problem) {
                return $barcode;
            }
            $format = $data['barcodeFormat'] ?? null;
            if (!is_string($format) || !in_array($format, self::FORMATS, true)) {
                return new Problem('invalid_input', 'barcodeFormat must be one of ' . implode(', ', self::FORMATS)
                    . '.');
            }
            if ($format === 'ean13' && !self::isEan13($barcode)) {
                return new Problem('invalid_input', 'That is no EAN-13 number: it has 13 digits, and the last one '
                    . 'checks the others. Read the barcode again.');
            }
            $properties = ['barcode' => $barcode, 'barcode_format' => $format];
        }
        if (isset($data['minimumSpend'])) {
            if (!is_int($data['minimumSpend']) || $data['minimumSpend'] < 0) {
                return new Problem('invalid_input', 'minimumSpend must be a whole number, 0 or more.');
            }
            $properties['minimum_spend'] = $data['minimumSpend'];
        }
        if (isset($data['paperOnly'])) {
            if (!is_bool($data['paperOnly'])) {
                return new Problem('invalid_input', 'paperOnly must be true or false.');
            }
            $properties['paper_only'] = $data['paperOnly'];
        }

        return $properties;
    }

    /** 13 digits whose sum, every second one three times, is a multiple of 10. */
    private static function isEan13(string $number): bool
    {
        if (preg_match('/^\d{13}$/D', $number) !== 1) {
            return false;
        }
        $sum = 0;
        foreach (str_split($number) as $place => $digit) {
            $sum += (int)$digit * ($place % 2 === 0 ? 1 : 3);
        }

        return $sum % 10 === 0;
    }
}

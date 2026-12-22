Feature: List coupons
  In order to know which coupons to take
  As the owner
  I want the coupons still to use

  Rules:
    - A coupon that was used is left out, and so is one whose last day is over.
    - Those valid today come first, then those still to start; of each, the first to end first.

  Background:
    Given today is "2026-01-07"

  Scenario: The coupons still to use
    Given Brain has these coupons not over yet:
      | title  | from       | to         | used       |
      | Coffee | 2026-01-01 | 2026-01-31 |            |
      | Bread  | 2026-01-07 | 2026-01-10 |            |
      | Cheese | 2026-01-08 | 2026-01-09 |            |
      | Milk   | 2026-01-01 | 2026-01-08 | 2026-01-05 |
    When I list the coupons
    Then the coupons are:
      | title  | from       | to         | valid today |
      | Bread  | 2026-01-07 | 2026-01-10 | yes         |
      | Coffee | 2026-01-01 | 2026-01-31 | yes         |
      | Cheese | 2026-01-08 | 2026-01-09 | no          |
    And Brain was asked for those not over at "2026-01-07T10:00:00+01:00"

  Scenario: What a coupon shows
    Given Brain has the coupon already, whole
    When I list the coupons
    Then the first coupon shows its barcode, its minimum, that only paper is accepted and its page

  Scenario: No coupons
    Given Brain has no coupons
    When I list the coupons
    Then there are no coupons to use

  Scenario: The coupons can't be read
    Given the list of coupons cannot be read
    When I list the coupons
    Then the coupon is refused as "unavailable"

Feature: Get spending
  In order to know what my items cost
  As the owner
  I want service totals grouped by category or year and kept by currency

  Rules:
    - The inventory service subtracts refunds and excludes shipping.
    - Currency totals are returned independently and are never converted.
    - Filters are echoed and from/to must be real YYYY-MM-DD dates.
    - Grouping must be CATEGORY or YEAR.

  Scenario: Category spending preserves currencies and filter period
    Given category spending has EUR and HUF totals
    When the owner asks for category spending since "2026-01-01"
    Then spending totals and currency policy are returned

  Scenario: Invalid calendar date is refused
    When the owner asks for yearly spending since "2026-02-30"
    Then the spending input is refused

  Scenario: Unsupported grouping is refused
    When the owner asks for monthly spending
    Then the spending input is refused

  Scenario: Spending outage is surfaced
    Given spending is unavailable
    When the owner asks for yearly spending
    Then the spending report is unavailable

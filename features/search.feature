Feature: Search records
  In order to find things in the hub
  As the owner
  I want matching cards with safe links and clear pagination

  Rules:
    - Search needs non-blank words and accepts page sizes from 1 through 50.
    - Matching cards are unique by service, type and document id.
    - Only same-origin relative admin paths are returned as links; unsafe links are removed.
    - A successful search preserves its page information and total count.

  Scenario: Matching records are deduplicated and unsafe links removed
    Given search results contain a duplicate card and unsafe links
    When the owner searches for "invoice"
    Then one card for each record is returned with safe links only

  Scenario: Blank words are refused
    When the owner searches for "   "
    Then the search input is refused

  Scenario: A page size above fifty is refused
    When the owner searches for "invoice" with page size 51
    Then the search input is refused

  Scenario: Search outage is surfaced as unavailable
    Given search is unavailable
    When the owner searches for "invoice"
    Then the search is unavailable

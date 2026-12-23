Feature: Search records
  In order to find things in the hub
  As the owner
  I want matching cards with safe links and clear pagination

  Rules:
    - Search needs non-blank words and accepts page sizes from 1 through 50.
    - Matching cards are unique by service, type and document id.
    - Only same-origin relative admin paths are returned as links; unsafe links are removed.
    - A successful search preserves its page information and total count, and says when only words were used.
    - A card that is a memory, or has one about it, names the memory to read.
    - Beside the cards stand the best few memories of the agent's own mind. They are left out of a later page and of a search narrowed to something else than memories, and the cards are given without them when Brain does not answer.

  Scenario: Matching records are deduplicated and unsafe links removed
    Given search results contain a duplicate card and unsafe links
    When the owner searches for "invoice"
    Then one card for each record is returned with safe links only

  Scenario: A card names the memory to read
    Given search finds a memory, a ride with a memory about it, and an item without one
    When the owner searches for "loop"
    Then the cards name these memories:
      | card   | memory                                     |
      | note-1 | owner/aaaaaaaa-0000-0000-0000-000000000001 |
      | ride-1 | owner/aaaaaaaa-0000-0000-0000-000000000002 |
      | item-1 |                                            |
    And I am told what each card was found by

  Scenario: Only words were used
    Given search could not use the meaning
    When the owner searches for "invoice"
    Then I am told the meaning was not used by the search

  Scenario: The agent's own memories stand beside the cards
    Given search results contain a duplicate card and unsafe links
    And Brain finds the agent's own memory about invoices
    When the owner searches for "invoice"
    Then the agent's own memory about invoices stands beside the cards
    And Brain was asked for the best 5 on "invoice" in "CLAUDE"

  Scenario: Each agent sees its own mind
    Given search results contain a duplicate card and unsafe links
    And ChatGPT is signed in
    When the owner searches for "invoice"
    Then Brain was asked for the best 5 on "invoice" in "CHATGPT"

  Scenario Outline: The own mind is part of a search for memories
    Given search results contain a duplicate card and unsafe links
    And Brain finds the agent's own memory about invoices
    When the owner searches with "<narrowed>"
    Then the agent's own memory about invoices stands beside the cards

    Examples:
      | narrowed                    |
      | the services brain and mail |
      | the types item and memory   |
      | no services at all          |

  Scenario Outline: The own mind is left out of a search for something else
    Given search results contain a duplicate card and unsafe links
    And Brain finds the agent's own memory about invoices
    When the owner searches with "<narrowed>"
    Then the cards are given without own memories
    And Brain was not asked

    Examples:
      | narrowed          |
      | the service bills |
      | the type item     |
      | a later page      |

  Scenario Outline: The cards are given when Brain gives no usable answer
    Given search results contain a duplicate card and unsafe links
    And Brain answers the search of the own mind with "<answer>"
    When the owner searches for "invoice"
    Then the cards are given without own memories

    Examples:
      | answer       |
      | a failure    |
      | half a reply |

  Scenario Outline: An incomplete answer of search is not given on
    Given search answers without its "<field>"
    When the owner searches for "invoice"
    Then the search is unavailable

    Examples:
      | field          |
      | nodes          |
      | pageInfo       |
      | totalCount     |
      | meaningSkipped |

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

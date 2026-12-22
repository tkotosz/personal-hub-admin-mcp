Feature: Get upload address
  Rules:
    - The address takes one file, once, and is given to nobody but the agent that asked.
    - No problem ever names an address.

  Scenario: A place for an invoice
    Given the files service gives upload addresses
    When the owner's agent asks for a place for "invoice.pdf"
    Then the address, the path "inbox/invoice.pdf" and when it expires are given
    And the files service was asked for "invoice.pdf" as "application/pdf"

  Scenario Outline: What is not a file name is not sent
    When the owner's agent asks for a place for "<name>"
    Then it is refused as "invalid_input", saying "<reason>"
    And the files service is asked nothing

    Examples:
      | name             | reason      |
      |                  | name        |
      | ..               | name        |
      | 2026/invoice.pdf | folders     |

  Scenario: A media type that is none
    When the owner's agent asks for a place for "invoice.pdf" as "a paper"
    Then it is refused as "invalid_input", saying "mediaType"
    And the files service is asked nothing

  Scenario: Uploads are switched off
    Given uploads are refused with "NOT_CONFIGURED"
    When the owner's agent asks for a place for "invoice.pdf"
    Then it is refused as "unavailable", saying "/browse?path=inbox&upload"

  Scenario: The name is refused
    Given uploads are refused with "INVALID_PATH"
    When the owner's agent asks for a place for "invoice.pdf"
    Then it is refused as "invalid_input", saying "INVALID_PATH"

  Scenario Outline: No usable answer
    Given the upload answer <problem>
    When the owner's agent asks for a place for "invoice.pdf"
    Then it is refused as "unavailable", saying "expires by itself"
    And the problem names no address

    Examples:
      | problem           |
      | does not come     |
      | has no path       |
      | has no address    |
      | has no expiry     |

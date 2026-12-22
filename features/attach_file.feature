Feature: Attach file
  Rules:
    - A file goes on exactly one thing: an item, a purchase or a memory.
    - What is recorded of it (its path, name, type and size) is read from the files service, never given.
    - The record keeps the path, so a file is moved to its place first.

  Scenario: A manual goes on an item
    Given the file "file-1" is at "inventory/item-1/manual.pdf"
    When the owner's agent attaches "file-1" to the item "item-1" as "MANUAL"
    Then the file is shown on the ITEM "Tent", and can be taken off as entry "entry-7"
    And the item was given the file as it is, as "MANUAL"

  Scenario: An invoice goes on a purchase, as what it is there by default
    Given the file "file-1" is at "inventory/purchases/order-1/invoice.pdf"
    When the owner's agent attaches "file-1" to the purchase "order-1"
    Then the file is shown on the PURCHASE "Example Shop"
    And the purchase was given the file as it is

  Scenario: A policy goes on a memory
    Given the file "file-1" is at "brain/contract/m1/policy.pdf"
    When the owner's agent attaches "file-1" to a memory
    Then the file is shown on the MEMORY "Home insurance", and can be undone as action "action-7"
    And the memory was given the file as it is

  Scenario: A file too large for the record's size goes without it
    Given the file "file-1" is a film of 3 gigabytes
    When the owner's agent attaches "file-1" to the item "item-1" as "OTHER"
    Then the item was given the file without a size

  Scenario Outline: A request that is not clear is not sent
    When the owner's agent attaches a file with <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the files service is asked nothing

    Examples:
      | problem                   | reason     |
      | nothing to put it on      | exactly one|
      | an item and a purchase    | exactly one|
      | a memory that is none     | memory ID  |
      | a role on a memory        | no role    |
      | a role that is none       | role       |
      | no file                   | fileId     |

  Scenario Outline: A file that can't be attached
    Given the file "file-1" <state>
    When the owner's agent attaches "file-1" to the item "item-1" as "MANUAL"
    Then it is refused as "<kind>", saying "<hint>"
    And nothing is attached

    Examples:
      | state               | kind        | hint      |
      | is not there        | not_found   | search    |
      | is deleted          | conflict    | deleted   |
      | is still in inbox   | conflict    | move_file |
      | has no path         | unavailable | files     |
      | has no name         | unavailable | files     |
      | gets no answer      | unavailable | could not |
      | gets another answer | unavailable | files     |

  Scenario Outline: It is refused where it should go
    Given the file "file-1" is at "documents/2026/paper.pdf"
    But the <target> refuses it with "<code>"
    When the owner's agent attaches "file-1" to the <target>
    Then it is refused as "<kind>", saying "<code>"

    Examples:
      | target   | code            | kind      |
      | item     | NOT_FOUND       | not_found |
      | purchase | NOT_FOUND       | not_found |
      | memory   | REFERENCE_TAKEN | conflict  |

  Scenario Outline: It is not known whether it was attached
    Given the file "file-1" is at "documents/2026/paper.pdf"
    But the <target> does not confirm it
    When the owner's agent attaches "file-1" to the <target>
    Then it is refused as "uncertain"

    Examples:
      | target   |
      | item     |
      | purchase |
      | memory   |

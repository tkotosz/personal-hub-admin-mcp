Feature: Move file
  Rules:
    - A file keeps its ID wherever it goes.
    - A path that is taken is refused: nothing is overwritten.

  Scenario: A manual goes to its item
    Given the files service moves files
    When the owner's agent moves "file-1" to "inventory/item 1/manual.pdf"
    Then the file is shown at "inventory/item 1/manual.pdf", with where to see it
    And only the new path was sent, with nothing about overwriting

  Scenario Outline: What is not a full path is not sent
    When the owner's agent moves "file-1" to "<path>"
    Then it is refused as "invalid_input", saying "full path"
    And the files service is asked nothing

    Examples:
      | path                 |
      | manual.pdf           |
      | /inventory/a.pdf     |
      | inventory/           |
      | inventory//a.pdf     |
      | inventory/../a.pdf   |
      | ./a.pdf              |

  Scenario: No file is named
    When the owner's agent moves "" to "inventory/item-1/manual.pdf"
    Then it is refused as "invalid_input", saying "fileId"

  Scenario Outline: The files service refuses it
    Given the move is refused with "<code>"
    When the owner's agent moves "file-1" to "inventory/item-1/manual.pdf"
    Then it is refused as "<kind>", saying "<hint>"

    Examples:
      | code         | kind          | hint         |
      | CONFLICT     | conflict      | another name |
      | NOT_FOUND    | not_found     | search       |
      | INVALID_PATH | invalid_input | Correct      |

  Scenario Outline: It is not known whether the file moved
    Given the move answer <problem>
    When the owner's agent moves "file-1" to "inventory/item-1/manual.pdf"
    Then it is refused as "uncertain", saying "Look for the file with search"

    Examples:
      | problem       |
      | does not come |
      | has no id     |
      | has no path   |
      | has no name   |

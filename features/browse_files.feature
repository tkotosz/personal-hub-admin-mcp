Feature: Browse files
  Rules:
    - Without a folder the ones at the top are listed.
    - A page is never the whole: totalCount says how many files the folder has.

  Scenario: The folders at the top
    Given the files service has the folders "documents" and "inbox"
    When the owner looks at the top of the files
    Then the folders "documents" and "inbox" are listed, and no files

  Scenario: What is in a folder
    Given the files service has a folder with "quote.pdf" and the folder "2026"
    When the owner looks into "documents/boiler"
    Then the folder "documents/boiler/2026" is listed, and "quote.pdf" with where to see it, one of 7
    And the files service was asked for the first 50 files of "documents/boiler"

  Scenario: The next page of a folder
    Given the files service has a folder with "quote.pdf" and the folder "2026"
    When the owner looks at the 5 files of "documents/boiler" after "cursor-1"
    Then the files service was asked for the first 5 files of "documents/boiler" after "cursor-1"

  Scenario: A folder that does not exist
    Given the files service knows no such folder
    When the owner looks into "documents/boat"
    Then it is refused as "not_found", saying "documents/boat"

  Scenario Outline: A folder that is not valid is not asked for
    When the owner looks into a folder with <problem>
    Then it is refused as "invalid_input", saying "<field>"
    And nothing is asked of the files service

    Examples:
      | problem              | field |
      | a slash at its start | path  |
      | a way up             | path  |
      | a number as path     | path  |
      | a page of 101        | first |

  Scenario Outline: No usable answer about the files
    Given the files service <problem>
    When the owner looks <where>
    Then it is refused as "unavailable", saying "<hint>"

    Examples:
      | problem                          | where                   | hint          |
      | can't be reached                 | at the top of the files | could not     |
      | can't be reached                 | into "documents/boiler" | could not     |
      | answers with something else      | at the top of the files | files service |
      | answers with something else      | into "documents/boiler" | files service |
      | answers with a folder of nothing | into "documents/boiler" | files service |

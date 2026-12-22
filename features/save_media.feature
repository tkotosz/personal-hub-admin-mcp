Feature: Save media
  Rules:
    - Without an ID a new entry is added: it has a kind, a status and a title.
    - With an ID that entry is changed: what is not mentioned stays, what is given as nothing is cleared.

  Scenario: A series the owner wants to watch
    Given the media service saves entries
    When the owner adds the series "Night Ferry", want to, with a link and its creators
    Then the entry is shown with where to see it
    And a new entry was sent with what was given, and nothing else

  Scenario: What is given as nothing is left out of a new entry
    Given the media service saves entries
    When the owner adds the book "Glass Orchards", finished, with no note
    Then a new entry was sent without a note

  Scenario: Finished it, eight out of ten
    Given the media service saves entries
    When the owner finished "entry-1" in "2026-12", rated 8
    Then the entry is shown with where to see it
    And the change of "entry-1" was sent with its status, rating and day, and nothing else

  Scenario: Four stars of five
    Given the media service saves entries
    When the owner rates "entry-1" 4 out of 5
    Then the change of "entry-1" was sent with 4 out of 5

  Scenario: The note and the links are cleared
    Given the media service saves entries
    When the owner clears the note and the links of "entry-1"
    Then the change of "entry-1" was sent with a cleared note and links

  Scenario Outline: A new entry that is not valid is not sent
    When the owner adds an entry with <problem>
    Then it is refused as "invalid_input", saying "<field>"
    And the media service is asked nothing

    Examples:
      | problem                      | field         |
      | no kind                      | kind          |
      | no status                    | status        |
      | no title                     | title         |
      | an unknown kind              | kind          |
      | an unknown status            | status        |
      | a title of 301 characters    | originalTitle |
      | a title of only spaces       | originalTitle |
      | a note of two lines          | note          |
      | a note of 501 characters     | note          |
      | a number as note             | note          |
      | the year 1799                | year          |
      | the year 2201                | year          |
      | 31 creators                  | creators      |
      | a creator of only spaces     | creators      |
      | a creator of 201 characters  | creators      |
      | a number as creator          | creators      |
      | one creator, not a list      | creators      |
      | 31 links                     | links         |
      | one link, not a list         | links         |
      | a link without a site        | links         |
      | a link with a long site name | links         |
      | a link with a space before   | links         |
      | a link that goes nowhere     | links         |
      | a text as link               | links         |
      | a rating of 11               | rating        |
      | a rating of 0                | rating        |
      | 6 stars of 5                 | rating        |
      | 7 out of 7                   | rating        |
      | a rating of 7.5              | rating        |
      | a number as rating           | rating        |
      | the month 13                 | finishedOn    |
      | finished 1001 times          | times         |

  Scenario: The largest values are fine
    Given the media service saves entries
    When the owner adds an entry with the longest texts and lists
    Then the entry is shown with where to see it

  Scenario Outline: A change that is not valid is not sent
    When the owner changes the entry "<entry>": <problem>
    Then it is refused as "invalid_input", saying "<hint>"
    And the media service is asked nothing

    Examples:
      | entry   | problem         | hint               |
      | entry-1 | nothing         | at least one field |
      | entry-1 | a cleared kind  | kind               |
      | entry-1 | a cleared state | status             |
      | entry-1 | a wrong year    | year               |
      |         | a new note      | id                 |

  Scenario Outline: The media service refuses it
    Given the media service refuses it with "<code>"
    When the owner rates "entry-1" 4 out of 5
    Then it is refused as "<kind>", saying "<hint>"

    Examples:
      | code          | kind          | hint       |
      | NOT_FOUND     | not_found     | find_media |
      | INVALID_ENTRY | invalid_input | Correct    |

  Scenario: It is not known whether it was saved
    Given the media service does not confirm it
    When the owner adds the book "Glass Orchards", finished, with no note
    Then it is refused as "uncertain", saying "find_media"

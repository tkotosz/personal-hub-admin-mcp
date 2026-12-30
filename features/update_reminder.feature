Feature: Update reminder
  Rules:
    - What is not mentioned stays as it is, also what this server doesn't know.
    - Only an open reminder of the owner is changed, at its current occurrence.

  Scenario: A new time leaves everything else as it was
    Given an open reminder with alert steps, a subject and a repeat
    When the owner changes the reminder's "time" to "10:30"
    Then the changed reminder is returned
    And the reminder is saved with only its "time" changed

  Scenario: Several things change at once
    Given an open reminder with alert steps, a subject and a repeat
    When the owner renames the reminder, moves it to "2027-02-01" and makes it stay until answered
    Then the reminder is saved with the new name, day and staying, and all else as it was

  Scenario: A reminder is made to end with its day
    Given an open reminder with alert steps, a subject and a repeat
    When the owner makes the reminder end with its day
    Then the reminder is saved to close by itself, and all else as it was

  Scenario Outline: A time or a repeat is taken off
    Given an open reminder with alert steps, a subject and a repeat
    When the owner takes the "<field>" off the reminder
    Then the reminder is saved without its "<field>", and all else as it was

    Examples:
      | field  |
      | time   |
      | repeat |

  Scenario Outline: A change that is not valid is not sent
    When the owner changes the reminder with <problem>
    Then it is refused as "invalid_input", saying "<hint>"
    And no reminder is read or saved

    Examples:
      | problem                   | hint               |
      | nothing                   | at least one field |
      | an empty title            | title              |
      | no title                  | title              |
      | a day that does not exist | date               |
      | no day                    | date               |
      | a time that is not one    | time               |
      | a time with more after it | time               |
      | a time with more before   | time               |
      | a number as time          | time               |
      | an empty repeat           | repeat             |
      | a number as repeat        | repeat             |
      | a word for staying        | sticky             |
      | no staying                | sticky             |
      | a word for closing        | closesItself       |
      | no reminder named         | id and occurrence  |
      | no occurrence named       | id and occurrence  |

  Scenario Outline: A reminder that can't be changed is left alone
    Given the reminder is <state>
    When the owner changes the reminder's "time" to "10:30"
    Then it is refused as "<kind>", saying "<hint>"
    And no reminder is saved

    Examples:
      | state                       | kind        | hint             |
      | not there                   | not_found   | get_agenda       |
      | kept by an automation rule  | conflict    | changed there    |
      | completed                   | conflict    | set_reminder     |
      | at a later occurrence       | conflict    | 2027-01-22       |
      | without a definition        | unavailable | Nothing          |
      | not readable                | unavailable | could not        |

  Scenario: The reminder changes between reading and saving
    Given an open reminder with alert steps, a subject and a repeat
    But the reminder changes before it is saved
    When the owner changes the reminder's "time" to "10:30"
    Then it is refused as "conflict", saying "current occurrence"

Feature: Change a lap
  Rules:
    - What the owner says was no lap is left out, and can come back.
    - Only what is given changes, and a title or a reason given as nothing is taken away.

  Scenario Outline: The owner says something about a lap
    Given the trips service changes laps
    When the owner says of the lap "lap-1": <change>
    Then the lake is shown with its laps as they are now
    And the trips service was asked to change of the lap "lap-1" only: <change>

    Examples:
      | change                      |
      | it was none                 |
      | it was one after all        |
      | a title                     |
      | no title                    |
      | why it is not the fastest   |
      | it may be the fastest again |

  Scenario Outline: What is not valid is not sent
    When the owner changes a lap with <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the trips service is asked nothing

    Examples:
      | problem            | reason                            |
      | no lake            | lakeId is required                |
      | no lap             | lapId is required                 |
      | an empty lake      | lakeId must be                    |
      | an empty lap       | lapId must be                     |
      | an answer in words | isLap must be                     |
      | an empty title     | title must be                     |
      | a title too long   | title must be                     |
      | a reason too long  | notFastestBecause must be         |
      | nothing to change  | Give at least one field to change |

  Scenario: There is no such lap
    Given the trips service refuses to "change the lap" with "NOT_FOUND"
    When the owner says of the lap "lap-9": it was none
    Then it is refused as "not_found", saying "of a lake or a lap with list_lakes"

  Scenario: It is not known whether it was changed
    Given the trips service does not confirm to "change the lap"
    When the owner says of the lap "lap-1": it was none
    Then it is refused as "uncertain", saying "Look with list_lakes before trying again"

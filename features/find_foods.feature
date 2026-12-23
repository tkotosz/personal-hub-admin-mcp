Feature: Find foods
  Rules:
    - A food is found by words of its names; without words it is the whole table.
    - Every usual meal comes with it.

  Scenario: Foods found by words
    Given the food service has oats and the usual breakfast
    When the owner asks for foods with "zab"
    Then oats and the usual breakfast are found
    And the food service was asked for the words "zab"

  Scenario: The whole table
    Given the food service has oats and the usual breakfast
    When the owner asks for the table of foods
    Then oats and the usual breakfast are found
    And the food service was asked for the words ""

  Scenario Outline: The table cannot be read
    Given the food service <trouble> for foods
    When the owner asks for the table of foods
    Then it is refused as "unavailable"

    Examples:
      | trouble                     |
      | is down                     |
      | answers without a table     |
      | answers without foods       |
      | answers without usual meals |

  Scenario: Words that are none
    When the owner asks for foods with " "
    Then it is refused as "invalid_input"
    And the food service is asked nothing

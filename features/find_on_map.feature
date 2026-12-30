Feature: Find a place on the map
  Rules:
    - Each match has its position, what the map says it is, and the spot it is saved as already.
    - Nothing is asked with words or a country that are not valid.

  Scenario: One is saved already, another is not
    Given the map knows Heron Falls, saved already, and Heron Falls Inn
    When the agent looks for "Heron Falls, Riverton" on the map
    Then both places are given with their positions, the falls with the spot they are saved as
    And the map was asked for "Heron Falls, Riverton"

  Scenario: Only in one country
    Given the map knows nothing by these words
    When the agent looks for "Heron Falls" on the map of "XA"
    Then no places are given
    And the map was asked for "Heron Falls" in "XA"

  Scenario Outline: What is looked for is not valid
    When the agent looks on the map with <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the explore service is asked nothing

    Examples:
      | problem                    | reason                 |
      | no words                   | query is required      |
      | only spaces                | query must be 1 to 200 |
      | 201 characters             | query must be 1 to 200 |
      | a country in small letters | two capital letters    |
      | a country by its name      | two capital letters    |
      | a number as the country    | two capital letters    |

  Scenario: The longest words are fine
    Given the map knows nothing by these words
    When the agent looks on the map with 200 characters
    Then no places are given

  Scenario: The map does not answer
    Given the explore service refuses to "look on the map" with "UNAVAILABLE"
    When the agent looks for "Heron Falls" on the map
    Then it is refused as "unavailable", saying "never give a position from memory"

  Scenario: The explore service gives no usable answer
    Given the explore service answers without the places
    When the agent looks for "Heron Falls" on the map
    Then it is refused as "unavailable", saying "The explore service gave no usable answer"

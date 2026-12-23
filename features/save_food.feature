Feature: Save food
  Rules:
    - Only the calories of a food have to be known.
    - A correction needs the food's ID; it takes the place of all that was there.

  Scenario: A new food
    Given the food service keeps foods
    When the owner saves oats
    Then oats are shown as they are kept
    And the food service was given oats with only what was said

  Scenario Outline: A food that is not valid is not sent
    When the owner saves oats with <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the food service is asked nothing

    Examples:
      | problem                 | reason                                        |
      | no source               | source is required                            |
      | no calories             | values: kcal is required                      |
      | calories below zero     | values: kcal must be a number from 0          |
      | values that are none    | values: kcal is required                      |
      | a unit nobody knows     | unit must be one of GRAM, PIECE, PORTION      |
      | an empty other name     | otherNames 2 must be 1 to 200                 |
      | too many other names    | otherNames must be a list of 0 to 20          |

  Scenario: Its name is taken
    Given the food service refuses to "save the food" with "TAKEN"
    When the owner saves oats
    Then it is refused as "conflict", saying "Take the one that is there"

  Scenario: It is not known whether the food was saved
    Given the food service does not confirm to "save the food"
    When the owner saves oats
    Then it is refused as "uncertain", saying "Look with find_foods"

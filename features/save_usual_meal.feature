Feature: Save usual meal
  Rules:
    - A usual meal is foods of the table with their amounts, under one name.

  Scenario: A usual meal
    Given the food service keeps usual meals
    When the owner saves the usual breakfast with 60 of "food-1"
    Then the usual breakfast is shown as it is kept
    And the food service was given the usual breakfast with 60 of "food-1"

  Scenario Outline: A usual meal that is not valid is not sent
    When the owner saves the usual breakfast with <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the food service is asked nothing

    Examples:
      | problem           | reason                                    |
      | no foods          | foods must be a list of 1 to 50           |
      | none of a food    | foods 1: amount must be a number above 0  |
      | a food without ID | foods 1: foodId is required               |

  Scenario: A usual meal of a food that is not there
    Given the food service refuses to "save the usual meal" with "NOT_FOUND"
    When the owner saves the usual breakfast with 60 of "food-9"
    Then it is refused as "not_found", saying "find_foods"

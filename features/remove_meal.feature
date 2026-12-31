Feature: Remove meal
  Rules:
    - A meal that is removed is one nobody told of; its ordered dishes wait to be eaten again.

  Scenario: What was told is forgotten
    Given the food service keeps meals
    When the owner removes the "LUNCH" of "2027-01-04"
    Then the day is shown with its meals
    And the food service was asked to forget the "LUNCH" of "2027-01-04"

  Scenario: A meal nobody knows is not removed
    When the owner removes the "SUPPER" of "2027-01-04"
    Then it is refused as "invalid_input"
    And the food service is asked nothing

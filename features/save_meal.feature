Feature: Tell what a meal was
  Rules:
    - A line is one thing: a food, a usual meal, a dish that was ordered, or a name with its values.
    - The lines take the place of what is known of the meal, unless they are to be added.
    - No lines mean that nothing was eaten.

  Scenario: A dinner of a food, a usual meal, half of a dish and something else
    Given the food service keeps meals
    When the owner tells the "DINNER" of "2027-01-04" with one of each
    Then the day is shown with its meals
    And the food service was given one of each for the "DINNER" of "2027-01-04"

  Scenario: Something is added to the lunch
    Given the food service keeps meals
    When the owner adds a coffee to the "LUNCH" of "2027-01-04"
    Then the food service was asked to add the coffee to the "LUNCH" of "2027-01-04"

  Scenario: A lunch that was skipped
    Given the food service keeps meals
    When the owner tells that the "LUNCH" of "2027-01-04" was nothing
    Then the food service was given no lines for the "LUNCH" of "2027-01-04"

  Scenario Outline: A meal that is not valid is not sent
    When the owner tells a meal with <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the food service is asked nothing

    Examples:
      | problem                   | reason                                  |
      | no lines given            | lines is required                       |
      | a second breakfast        | meal must be one of                     |
      | an empty line             | lines 1 must be exactly one of          |
      | a food and a name         | lines 1 must be exactly one of          |
      | a name without values     | lines 1: values go with a name          |
      | a food with values        | lines 1: values go with a name          |
      | none of a food            | lines 1: amount must be a number above  |
      | values without calories   | lines 1: values: kcal is required       |
      | an add that is a word     | add must be true or false               |

  Scenario Outline: The food service refuses the meal
    Given the food service refuses to "save the meal" with "<code>"
    When the owner tells the "DINNER" of "2027-01-04" with one of each
    Then it is refused as "<kind>", saying "<reason>"

    Examples:
      | code        | kind          | reason          |
      | NOT_FOUND   | not_found     | find_foods      |
      | NOT_ORDERED | not_found     | needs its dishDay |
      | INVALID     | invalid_input | Correct the request |

  Scenario: It is not known whether the meal was saved
    Given the food service does not confirm to "save the meal"
    When the owner tells the "DINNER" of "2027-01-04" with one of each
    Then it is refused as "uncertain", saying "Look at the day with get_food_days"

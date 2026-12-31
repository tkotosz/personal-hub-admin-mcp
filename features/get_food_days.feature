Feature: Get food days
  Rules:
    - One day unless its end is said; at most 100 days at once.
    - What nobody told of yet is said, so that a day half entered does not look like a day of eating little.
    - An ordered dish waits until somebody says it was eaten; it is never counted before.
    - A day to come has what was ordered for it.
    - The target is what is usually burned and the goal; without the watch's numbers the meals are given all the same.

  Scenario: A day with an ordered lunch
    Given the food service knows the day "2027-01-04" with an ordered lunch
    When the owner asks for the food of "2027-01-04"
    Then the day has its lunch, the dish that waits, and the order
    And the meals missing are "BREAKFAST, DINNER"
    And the food service was asked for "2027-01-04" through "2027-01-04"

  Scenario: Days without an order
    Given the food service knows the day "2027-01-05" without an order
    When the owner asks for the food from "2027-01-05" through "2027-04-14"
    Then the day has no order
    And the food service was asked for "2027-01-05" through "2027-04-14"

  Scenario Outline: What was burned, and what there was to eat
    Given the food service knows the day "2027-01-04" without an order
    And the owner burned "<total>" on "2027-01-04", and usually "<usual>"
    When the owner asks for the food of "2027-01-04"
    Then the day has "<burned>" burned and a target of "<target>"

    Examples:
      | total             | usual             | burned  | target  |
      | 2500              | 2400              | 2500    | 2200    |
      | an unknown number | 2400              | unknown | 2200    |
      | 900               | an unknown number | 900     | unknown |

  Scenario: The health service gives something nobody understands
    Given the food service knows the day "2027-01-04" without an order
    And the health service gives something else
    When the owner asks for the food of "2027-01-04"
    Then the day has "unknown" burned and a target of "unknown"

  Scenario Outline: A question that is not valid is not asked
    When the owner asks for the food with <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the food service is asked nothing

    Examples:
      | problem                   | reason                 |
      | no day                    | from is required       |
      | a day that does not exist | must be a valid day    |
      | the end before the start  | must not be before     |
      | more than 100 days        | At most 100 days       |

  Scenario Outline: The food service gives no usable answer
    Given the food service <trouble> for days
    When the owner asks for the food of "2027-01-04"
    Then it is refused as "unavailable"

    Examples:
      | trouble                |
      | is down                |
      | answers without meals  |
      | answers without orders |

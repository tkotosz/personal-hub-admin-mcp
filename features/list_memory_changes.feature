Feature: List memory changes
  Rules:
    - Every change made to the memories is listed, the newest first, a page at a time.
    - Each says what was done, by whom, and the action to undo it by.

  Scenario: See the latest change
    Given Brain has recorded that Claude renamed the bicycle
    When I list the latest changes
    Then I see the renaming with its action

  Scenario: More changes at once than allowed
    When I list the latest 51 changes
    Then the changes are refused as "invalid_input"

  Scenario Outline: Brain gives no usable answer
    Given Brain answers the changes with "<answer>"
    When I list the latest changes
    Then the changes are refused as "unavailable"

    Examples:
      | answer       |
      | a failure    |
      | half a reply |

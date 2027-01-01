Feature: Tick a to-do of a trip
  Rules:
    - A to-do is done unless it is said that it is not after all.
    - What is still open of the trip is given with it.

  Scenario Outline: A to-do is ticked
    Given the trips service ticks to-dos
    When the owner says that "todo-3" of "trip/1" is <how>
    Then the to-do is shown, with those of the trip that are still open
    And the trips service was told that "todo-3" of "trip/1" is <told>

    Examples:
      | how        | told     |
      | ticked     | done     |
      | done       | done     |
      | not done   | not done |

  Scenario: There is no such to-do
    Given the trips service refuses to "tick the to-do" with "NOT_FOUND"
    When the owner says that "todo-9" of "trip/1" is done
    Then it is refused as "not_found", saying "of a to-do with read_trip_plan"

  Scenario Outline: What is not valid is not sent
    When the owner says that <which> is <how>
    Then it is refused as "invalid_input", saying "<reason>"
    And the trips service is asked nothing

    Examples:
      | which             | how    | reason                   |
      | "" of "trip/1"    | done   | todoId must be           |
      | "todo-3" of ""    | done   | tripId must be           |
      | a to-do of none   | done   | tripId is required       |
      | nothing of a trip | done   | todoId is required       |
      | "todo-3" of "t"   | maybe  | isDone must be           |

  Scenario Outline: It is not known whether it was ticked
    Given the trips service <answers>
    When the owner says that "todo-3" of "trip/1" is done
    Then it is refused as "uncertain", saying "read_trip_plan"

    Examples:
      | answers                                       |
      | does not confirm to "tick the to-do"          |
      | answers to "tick the to-do" without a plan    |

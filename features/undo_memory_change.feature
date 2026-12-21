Feature: Undo memory change
  Rules:
    - One change is taken back as a whole, by its action.
    - The undo is an action of its own.
    - A change later actions depend on is refused.

  Scenario: Take a change back
    Given Brain can take the change back
    When I undo the change
    Then I receive the undo with its own action and the action it took back

  Scenario: Later changes stand in the way
    Given Brain refuses to take the change back because of later changes
    When I undo the change
    Then the undo is refused as "conflict"

  Scenario: Brain does not say what it undid
    Given Brain answers the undo without what it undid
    When I undo the change
    Then the undo is refused as "uncertain"

  Scenario: Something that is no action is not sent
    When I try to undo "the last one"
    Then the undo is refused as "invalid_input"
    And Brain received no undo

  Scenario: Brain could not confirm the undo
    Given Brain could not confirm the undo
    When I undo the change
    Then the undo is refused as "uncertain"

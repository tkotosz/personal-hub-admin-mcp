Feature: Get rule run
  Rules:
    - Each step says what it was given, what it gave and what went wrong.

  Scenario: Why a run failed
    Given the automations service has the run "run-1", which failed at its second step
    When the owner opens the run "run-1"
    Then the run is shown with what started it and its 2 steps, the second with what went wrong
    And the automations service was asked for the run "run-1"

  Scenario: A run that is no longer kept
    Given the automations service no longer has the run
    When the owner opens the run "run-9"
    Then it is refused as "not_found", saying "30 days"

  Scenario: No run named
    When the owner opens a run without naming it
    Then it is refused as "invalid_input", saying "runId"
    And the automations service is asked nothing

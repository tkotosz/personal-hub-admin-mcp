Feature: Get hub status
  Rules:
    - Only what is not well is named one by one; the rest is counted.
    - What did not answer is said to be not known, never that it is fine.

  Scenario: Something is wrong
    Given in the hub one of 3 services is failing, a connection expired, a source fails and rules failed
    When the owner asks how the hub is
    Then the failing service is named with its problem, one of 3
    And the expired connection is listed, and the service that has none
    And the failing source is listed with what to do, and the other without a problem
    And the runs that went wrong are listed, the latest first
    And nothing is said to be not known

  Scenario: An old problem of a source that works again is not told
    Given in the hub a source works again after a problem
    When the owner asks how the hub is
    Then the source is listed without its old problem

  Scenario Outline: A part does not answer
    Given in the hub one of 3 services is failing, a connection expired, a source fails and rules failed
    But the hub gives no answer about its <part>
    When the owner asks how the hub is
    Then only the <part> are said to be not known

    Examples:
      | part        |
      | services    |
      | connections |
      | sources     |
      | failedRuns  |

  Scenario: Nothing answers
    When the owner asks how the hub is
    Then it is refused as "unavailable", saying "Nothing in the hub answered"

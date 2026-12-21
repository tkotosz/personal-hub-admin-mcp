Feature: Dry run proposal
  Rules:
    - What the intake would decide for a record is told without writing anything.
    - The decision comes with its reasons, and the choices when it would be held.

  Scenario: A mail that would be held
    Given the intake would hold the mail
    When I try the mail "m-1" of the service "gmail"
    Then I see the intake would hold it, with its reasons and 2 choices
    And Brain was given the mail as a record to look at

  Scenario: A record that would be kept
    Given the intake would keep the record
    When I try the mail "m-1" of the service "gmail"
    Then I see the intake would keep it

  Scenario: Brain refuses the record
    Given Brain refuses the record as invalid
    When I try the mail "m-1" of the service "gmail"
    Then the trial is refused as "invalid_input"

  Scenario Outline: A record that is not valid is not sent
    When I try a record with "<problem>"
    Then the trial is refused as "invalid_input"
    And Brain received no record to look at

    Examples:
      | problem                    |
      | no record ID               |
      | a kind nobody knows        |
      | a change nobody knows      |
      | a service with capitals    |
      | properties that are a list |
      | an empty title             |
      | a moment that is no date   |

  Scenario: The intake gives no decision
    Given Brain answers the trial without a decision
    When I try the mail "m-1" of the service "gmail"
    Then the trial is refused as "unavailable"

  Scenario: The intake gives no answer
    Given Brain gives no answer for the trial
    When I try the mail "m-1" of the service "gmail"
    Then the trial is refused as "unavailable"

Feature: Filter rules
  Rules:
    - The filter rules are listed newest first, of one service when asked.
    - At most 100 are given, with how many there are.

  Scenario: Read every rule
    Given Brain has two filter rules
    When I read the filter rules
    Then I see both rules and that none was left out

  Scenario: Read the rules of one service
    Given Brain has two filter rules
    When I read the filter rules of the service "gmail"
    Then Brain was asked for the rules of "gmail"

  Scenario: Too many rules are cut
    Given Brain holds 120 filter rules in all
    When I read the filter rules
    Then I see 100 rules out of 120, and that some were left out

  Scenario: A row that is no rule is left out
    Given Brain has a rule and a row that is no rule
    When I read the filter rules
    Then I see only the rule, out of 2 rows

  Scenario: Rules that are no list are unavailable
    Given Brain gives rules that are no list
    When I read the filter rules
    Then the rules are refused as "unavailable"

  Scenario: A service that is no service name is not sent
    When I read the filter rules of the service "Gmail Inbox"
    Then the rules are refused as "invalid_input"
    And Brain received no request for rules

  Scenario: The rules are unavailable
    Given Brain gives no answer for the rules
    When I read the filter rules
    Then the rules are refused as "unavailable"

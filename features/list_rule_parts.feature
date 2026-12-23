Feature: List rule parts
  Rules:
    - Without names everything is listed briefly; an action that is named is given in full.
    - An action that deletes, publishes or sends mail is marked: only the owner puts it in a rule.

  Scenario: Everything there is
    Given the automations service has 3 actions of 2 services
    When the owner asks what a rule can be built from
    Then the events and the 3 actions are listed briefly, "mail_send" as the owner's only

  Scenario: Only one service
    Given the automations service has 3 actions of 2 services
    When the owner asks what "media" offers a rule
    Then only the action "media_add" is listed

  Scenario: Some actions in full
    Given the automations service has 3 actions of 2 services
    When the owner asks for the actions "mail_send" and "media_add" in full
    Then both are given with what they do and take, in that order, without the events

  Scenario: An action that does not exist
    Given the automations service has 3 actions of 2 services
    When the owner asks for the actions "media_add" and "media_burn" in full
    Then it is refused as "not_found", saying "media_burn"

  Scenario Outline: Names that are not valid
    When the owner asks for actions with <problem>
    Then it is refused as "invalid_input", saying "actions"
    And the automations service is asked nothing

    Examples:
      | problem              |
      | no names             |
      | one name, not a list |
      | a number as a name   |
      | 21 names             |

  Scenario Outline: No usable answer about the parts
    Given the automations service <problem>
    When the owner asks what a rule can be built from
    Then it is refused as "unavailable", saying "<hint>"

    Examples:
      | problem              | hint                |
      | is down              | could not           |
      | gives another answer | automations service |

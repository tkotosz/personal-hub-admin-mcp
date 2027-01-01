Feature: Plan a trip
  Rules:
    - A new trip needs a name, its dates and a time zone; the ideas it comes from and whether the dates are settled are saved with it.
    - Of a trip that is there only what is given changes, and a text given as nothing is taken away.
    - When the trip was saved and its plan was refused, that is said, so that it is not made twice.
    - When its dates or days off move, it is said that what was made for it elsewhere may no longer fit.
    - Whether the public site names it is not changed here.

  Scenario: A new trip with only a name and its dates
    Given the trips service makes trips
    When the owner plans the new trip "Lantern Coast"
    Then the trip is shown with where to see it, and nothing of its plan
    And the trips service was only asked to make "Lantern Coast"
    And no one is told that calendar entries and reminders may no longer fit

  Scenario: A new trip from an idea, with a plan
    Given the trips service makes trips
    And the trips service changes plans
    When the owner plans the new trip "Lantern Coast" from an idea, with a summary and a to-do
    Then the trip is shown with its plan
    And the trips service was asked to make "Lantern Coast" from the idea, then to save the summary and the to-do
    And no one is told that calendar entries and reminders may no longer fit

  Scenario: Something of a plan changes
    Given the trips service changes plans
    When the owner changes the plan of "trip/1": another summary and no people
    Then the trip is shown with its plan
    And the trips service was given for "trip/1" only another summary and no people
    And no one is told that calendar entries and reminders may no longer fit

  Scenario Outline: The days off move
    Given the trips service changes plans
    When the owner changes the plan of "trip/1": <change>
    Then the trips service was given for "trip/1" only <change>
    And it is said that calendar entries and reminders may no longer fit

    Examples:
      | change                |
      | other days off        |
      | other days of working |

  Scenario Outline: The trip moves
    Given the trips service changes trips
    When the owner changes the trip "trip/1": <change>
    Then the trip is shown with where to see it, and nothing of its plan
    And the trips service was asked to change of the trip "trip/1" only <change>
    And it is said that calendar entries and reminders may no longer fit

    Examples:
      | change            |
      | a later start     |
      | an earlier end    |
      | another time zone |

  Scenario: The trip gets another name
    Given the trips service changes trips
    When the owner changes the trip "trip/1": another name
    Then the trips service was asked to change of the trip "trip/1" only another name
    And no one is told that calendar entries and reminders may no longer fit

  Scenario: The trip and its plan change together
    Given the trips service changes trips
    And the trips service changes plans
    When the owner changes the name and the summary of "trip/1"
    Then the trip is shown with its plan
    And the trips service was asked to change the trip first, then its plan

  Scenario: The public site is not for an agent
    Given the trips service changes plans
    When the owner changes the plan of "trip/1": the site and a summary
    Then the trips service was given for "trip/1" only a summary

  Scenario Outline: What is not valid is not sent
    When the owner plans a trip with <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the trips service is asked nothing

    Examples:
      | problem                       | reason                          |
      | no name                       | name is required                |
      | no first day                  | from is required                |
      | no last day                   | to is required                  |
      | no time zone                  | timeZone is required            |
      | a name of 121 characters      | name must be 1 to 120           |
      | a first day that is none      | from must be a valid day        |
      | a last day that is none       | to must be a valid day          |
      | an empty time zone            | timeZone must be                |
      | an empty ID                   | tripId must be                  |
      | an ID and nothing to change   | Give at least one field         |

  Scenario: The plan of a new trip is refused
    Given the trips service makes trips
    And the trips service refuses to "change the plan" with "INVALID"
    When the owner plans the new trip "Lantern Coast" from an idea, with a summary and a to-do
    Then it is refused as "invalid_input", saying "The trip was made, its tripId is trip/1"
    And the reason of the trips service is said as well

  Scenario: The plan of a trip that moved is refused
    Given the trips service changes trips
    And the trips service refuses to "change the plan" with "INVALID"
    When the owner changes the name and the summary of "trip/1"
    Then it is refused as "invalid_input", saying "time zone is saved. Of the plan: nothing was changed (INVALID"

  Scenario: The plan alone is refused
    Given the trips service refuses to "change the plan" with "INVALID"
    When the owner changes the plan of "trip/1": another summary and no people
    Then it is refused as "invalid_input" and nothing else is said before the reason

  Scenario: The trail it is on is not there
    Given the trips service refuses to "change the plan" with "NOT_FOUND"
    When the owner changes the plan of "trip/1": another summary and no people
    Then it is refused as "not_found", saying "of a trail and the numbers of its stages with list_trails"

  Scenario Outline: The trip itself is refused
    Given the trips service refuses to "<request>" with "NOT_FOUND"
    When the owner <does>
    Then it is refused as "not_found", saying "list_trip_year"
    And the trips service was asked once

    Examples:
      | request         | does                                          |
      | make the trip   | plans the new trip "Lantern Coast"            |
      | change the trip | changes the name and the summary of "trip/1"  |

  Scenario Outline: It is not known what was saved
    Given the trips service answers to "<request>" without a plan
    When the owner <does>
    Then it is refused as "uncertain", saying "list_trip_year"

    Examples:
      | request         | does                                                               |
      | make the trip   | plans the new trip "Lantern Coast"                                 |
      | change the plan | changes the plan of "trip/1": another summary and no people        |

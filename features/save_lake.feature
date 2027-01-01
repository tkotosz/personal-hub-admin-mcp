Feature: Save a lake
  Rules:
    - A new lake needs a name, the length of its loop, a time zone and the file with its shape.
    - Of a lake that is there only what is given changes, and a line given as nothing is taken away.
    - The answer has the laps found around it, so that a wrong shape shows at once.

  Scenario: A new lake
    Given the trips service saves lakes
    When the owner puts "Mirror Lake" on the list
    Then the saved lake is shown with the laps found
    And the trips service was asked to put "Mirror Lake" on the list

  Scenario Outline: Something of a lake changes
    Given the trips service saves lakes
    When the owner changes the lake "lake/1": <change>
    Then the saved lake is shown with the laps found
    And the trips service was asked to change of the lake "lake/1" only <change>

    Examples:
      | change             |
      | another shape      |
      | another loop       |
      | a page of its own  |
      | no page of its own |
      | its place to visit |
      | another line       |
      | no line            |

  Scenario Outline: What is not valid is not sent
    When the owner puts a lake on the list with <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the trips service is asked nothing

    Examples:
      | problem         | reason                 |
      | no name         | name is required       |
      | no loop         | loopMeters is required |
      | no time zone    | timeZone is required   |
      | no file         | fileId is required     |
      | a loop of 0     | loopMeters must be     |
      | a loop in words | loopMeters must be     |
      | a name too long | name must be           |
      | a line too long | text must be           |
      | an empty line   | text must be           |
      | an empty place  | spotId must be         |
      | a page in words | hasPage must be        |
      | an empty lake   | lakeId must be         |

  Scenario: Nothing to change
    When the owner changes nothing of the lake "lake/1"
    Then it is refused as "invalid_input", saying "Give at least one field to change"
    And the trips service is asked nothing

  Scenario Outline: The trips service refuses
    Given the trips service refuses to "save the lake" with "<code>"
    When the owner puts "Mirror Lake" on the list
    Then it is refused as "<kind>", saying "<next>"

    Examples:
      | code         | kind          | next                                   |
      | NOT_FOUND    | not_found     | of a file with browse_files            |
      | NOT_READABLE | invalid_input | Move the file into trips/lakes/        |
      | NO_GPX       | invalid_input | Correct the GPX file                   |
      | NO_SHORE     | invalid_input | tracks named shore, each a closed line |
      | NOT_CLOSED   | invalid_input | tracks named shore, each a closed line |
      | INVALID      | invalid_input | (INVALID at input.here)                |
      | UNAVAILABLE  | unavailable   | Try again shortly                      |

  Scenario: It is not known whether it was saved
    Given the trips service does not confirm to "save the lake"
    When the owner puts "Mirror Lake" on the list
    Then it is refused as "uncertain", saying "Look with list_lakes before trying again"

  Scenario: The answer has no lake
    Given the trips service answers to "save the lake" without a lake
    When the owner puts "Mirror Lake" on the list
    Then it is refused as "uncertain", saying "The change may already be saved"

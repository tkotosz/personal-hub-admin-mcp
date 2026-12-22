Feature: Find media
  Rules:
    - Every word given has to be in the titles or creators.
    - A page is never the whole: totalCount says how many match.

  Scenario: What was finished and liked
    Given the media service has the series "Night Ferry", and more of them
    When the owner looks for "ferry" among finished series rated 8 or more since "2026-01-01", the best first
    Then the series "Night Ferry" is shown with where to see it, one of 7, and where the next page starts
    And the media service was asked for exactly that

  Scenario: No filter gives the latest added
    Given the media service has the series "Night Ferry", and more of them
    When the owner looks at all media
    Then the media service was asked for the first 20 as they were added

  Scenario: The next page
    Given the media service has the series "Night Ferry", and more of them
    When the owner looks at the 5 after "cursor-1"
    Then the media service was asked for the first 5 after "cursor-1"

  Scenario Outline: A filter that is not valid is not sent
    When the owner looks for media with <problem>
    Then it is refused as "invalid_input", saying "<field>"
    And the media service is asked nothing

    Examples:
      | problem              | field        |
      | an unknown kind      | kinds        |
      | no kinds             | kinds        |
      | one kind, not a list | kinds        |
      | a number as a kind   | kinds        |
      | an unknown status    | statuses     |
      | a rating of 11       | minRating    |
      | only a month         | finishedFrom |
      | an unknown order     | order        |
      | a page of 51         | first        |

  Scenario Outline: No usable answer
    Given the media service <problem>
    When the owner looks at all media
    Then it is refused as "unavailable", saying "<hint>"

    Examples:
      | problem              | hint          |
      | is down              | could not     |
      | gives another answer | media service |

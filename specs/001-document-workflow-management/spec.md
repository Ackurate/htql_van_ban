# Feature Specification: Hệ thống Quản lý Văn bản & Điều hành theo Phòng ban

**Feature Branch**: `001-document-workflow-management`

**Created**: 2026-12-14

**Status**: Draft

**Input**: User description: "Xây dựng hệ thống quản lý văn bản đến, văn bản đi và văn bản nội bộ theo phòng ban. Văn thư tiếp nhận, tạo mới văn bản và đính kèm tệp (PDF/DOCX), phân loại độ mật (Thường, Mật, Tối mật). Lãnh đạo xem danh sách chờ duyệt, phê duyệt hoặc từ chối kèm ý kiến chỉ đạo và giao xử lý cho chuyên viên cụ thể. Chuyên viên chỉ xem và xử lý được văn bản thuộc phòng ban mình hoặc được giao đích danh. Quản trị viên theo dõi toàn bộ nhật ký hoạt động (Audit Log) và khóa tài khoản khi phát hiện bất thường."

## Clarifications

### Session 2026-12-14

- Q: Phạm vi truy cập và xử lý văn bản theo phòng ban của Văn thư (`clerk`) và Lãnh đạo (`leader`) nên được áp dụng như thế nào? → A: Văn thư (`clerk`) tiếp nhận, tạo mới và xem được văn bản của tất cả các phòng ban; Lãnh đạo (`leader`) chỉ xem, phê duyệt/từ chối và giao xử lý đối với văn bản thuộc phòng ban mình phụ trách.
- Q: Mức độ mật (`Thường`, `Mật`, `Tối mật`) nên giới hạn quyền xem và tải tệp đính kèm đối với Chuyên viên (`staff`) và Văn thư (`clerk`) như thế nào? → A: Văn bản `Thường` cho phép mọi Chuyên viên cùng phòng ban xem/tải; `Mật` và `Tối mật` chỉ cho phép Chuyên viên được giao đích danh và Lãnh đạo phòng phụ trách xem/tải (riêng Văn thư tạo văn bản giữ quyền xem/tải với `Mật`, còn với `Tối mật` bị khóa quyền tải tệp sau khi đã gửi trình duyệt).
- Q: Cách gắn phòng ban cho ba loại văn bản (đến, đi, nội bộ) và phạm vi Lãnh đạo giao Chuyên viên xử lý nên hoạt động như thế nào? → A: Mỗi văn bản gắn một phòng ban chủ trì (Lãnh đạo phòng đó chịu trách nhiệm phê duyệt); riêng `Văn bản nội bộ` ghi nhận thêm phòng ban nhận để phòng ban nhận theo dõi sau khi duyệt, và Lãnh đạo có thể giao xử lý đích danh cho Chuyên viên thuộc phòng mình hoặc chuyên viên phối hợp ở phòng khác.
- Q: Khi Lãnh đạo phê duyệt và giao xử lý cho nhiều Chuyên viên, điều kiện để văn bản chuyển sang trạng thái `Hoàn thành` và xử lý văn bản bị `Từ chối` nên hoạt động như thế nào? → A: Văn bản tự động chuyển sang `Hoàn thành` khi toàn bộ Chuyên viên được giao đánh dấu hoàn thành (hoặc chuyển thẳng `Hoàn thành` khi Lãnh đạo phê duyệt văn bản lưu/thông báo không giao chuyên viên); văn bản bị `Từ chối` quay về để Văn thư chỉnh sửa và trình duyệt lại, giữ nguyên lịch sử ý kiến chỉ đạo.
- Q: Cơ chế khóa tài khoản khi phát hiện dấu hiệu bất thường nên hoạt động hoàn toàn thủ công bởi Quản trị viên (`admin`) hay kết hợp khóa tạm thời tự động khi đăng nhập sai nhiều lần? → A: Áp dụng cơ chế kết hợp: hệ thống tự động khóa tạm thời khi đăng nhập thất bại liên tiếp vượt ngưỡng (mặc định 5 lần sai trong 15 phút, ghi nhận vào Audit Log), đồng thời Quản trị viên (`admin`) có thể khóa hoặc mở khóa thủ công bất kỳ lúc nào và vô hiệu hóa ngay mọi phiên làm việc hiện hành.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Tiếp nhận, Tạo mới Văn bản và Đính kèm Tệp An toàn (Priority: P1)

Văn thư tiếp nhận văn bản đến từ bên ngoài hoặc khởi tạo văn bản đi, văn bản nội bộ cho phòng ban phụ trách, phân loại mức độ mật (Thường, Mật, Tối mật), đính kèm các tệp tài liệu định dạng PDF hoặc DOCX và gửi lên hàng chờ phê duyệt của Lãnh đạo.

**Why this priority**: Đây là điểm khởi đầu của toàn bộ vòng đời văn bản; nếu không có luồng tiếp nhận, phân loại và lưu trữ tệp đính kèm an toàn, các quy trình phê duyệt, xử lý và kiểm toán phía sau không thể vận hành.

**Independent Test**: Có thể kiểm thử độc lập bằng cách đăng nhập với tài khoản Văn thư, tạo lần lượt văn bản đến/đi/nội bộ kèm tệp PDF và DOCX hợp lệ, thử tải lên một tệp giả mạo định dạng để kiểm tra bị từ chối, sau đó xác nhận văn bản chuyển sang trạng thái chờ duyệt và tệp đính kèm được bảo vệ riêng tư.

**Acceptance Scenarios**:

1. **Given** người dùng đăng nhập với vai trò Văn thư, **When** tạo mới văn bản (đến, đi hoặc nội bộ), chọn phòng ban liên quan, chọn độ mật (`Thường`, `Mật` hoặc `Tối mật`), đính kèm tệp PDF/DOCX hợp lệ và gửi trình duyệt, **Then** hệ thống lưu văn bản với mã định danh duy nhất, lưu tệp vào vùng riêng tư kèm mã kiểm tra toàn vẹn, đặt trạng thái `Chờ duyệt` và ghi nhận vào nhật ký hoạt động.
2. **Given** Văn thư đang tạo hoặc cập nhật văn bản ở trạng thái nháp/bị trả lại, **When** tải lên tệp không thuộc định dạng PDF/DOCX thực tế (kể cả tệp đổi tên mở rộng giả mạo) hoặc vượt quá dung lượng cho phép, **Then** hệ thống từ chối tệp, hiển thị thông báo lỗi rõ ràng và không lưu tệp vào hệ thống.
3. **Given** người dùng không có vai trò Văn thư (ví dụ Chuyên viên), **When** tìm cách thực hiện thao tác tiếp nhận hoặc tạo mới văn bản chính thức, **Then** hệ thống từ chối truy cập và ghi nhận sự kiện từ chối vào nhật ký hoạt động.

---

### User Story 2 - Phê duyệt, Từ chối kèm Ý kiến Chỉ đạo và Giao Xử lý (Priority: P2)

Lãnh đạo xem danh sách các văn bản đang chờ phê duyệt thuộc phạm vi quản lý của mình, xem nội dung cùng tệp đính kèm, sau đó phê duyệt kèm ý kiến chỉ đạo và chỉ định chuyên viên cụ thể thực hiện, hoặc từ chối kèm lý do để chuyển lại cho Văn thư chỉnh sửa.

**Why this priority**: Đây là bước điều hành cốt lõi giúp luân chuyển văn bản từ khâu tiếp nhận sang khâu thực thi công việc có trách nhiệm rõ ràng.

**Independent Test**: Có thể kiểm thử độc lập với tài khoản Lãnh đạo khi đã có văn bản ở trạng thái `Chờ duyệt`: thực hiện một lượt phê duyệt kèm ý kiến chỉ đạo và giao cho Chuyên viên A, và một lượt từ chối kèm lý do trả lại cho Văn thư, sau đó kiểm tra trạng thái văn bản, danh sách việc của Chuyên viên A và nhật ký hoạt động.

**Acceptance Scenarios**:

1. **Given** tồn tại các văn bản ở trạng thái `Chờ duyệt` trong phạm vi phụ trách của Lãnh đạo, **When** Lãnh đạo mở danh sách chờ duyệt và chọn phê duyệt một văn bản kèm ý kiến chỉ đạo (có thể chọn một hoặc nhiều chuyên viên xử lý, hoặc không giao chuyên viên đối với văn bản chỉ để thông báo/lưu), **Then** hệ thống cập nhật trạng thái văn bản sang `Đang xử lý` (nếu có phân công chuyên viên) hoặc `Hoàn thành` (nếu không phân công chuyên viên), lưu lịch sử ý kiến chỉ đạo, phân công đích danh cho chuyên viên được chọn và ghi nhật ký hoạt động.
2. **Given** Lãnh đạo đang xem một văn bản `Chờ duyệt`, **When** chọn từ chối và nhập lý do/ý kiến chỉ đạo yêu cầu bổ sung, **Then** hệ thống chuyển văn bản về trạng thái `Từ chối` để Văn thư chỉnh sửa và trình duyệt lại, lưu ý kiến chỉ đạo vào lịch sử và ghi nhật ký hoạt động; nếu bỏ trống lý do từ chối thì hệ thống yêu cầu nhập trước khi xác nhận.
3. **Given** Lãnh đạo thuộc Phòng Ban A, **When** tìm cách xem hoặc phê duyệt văn bản nội bộ/văn bản thuộc Phòng Ban B mà mình không được giao phụ trách, **Then** hệ thống từ chối truy cập và ghi nhận sự kiện từ chối quyền.

---

### User Story 3 - Xem và Xử lý Văn bản theo Phòng ban & Phân công Đích danh (Priority: P3)

Chuyên viên xem danh sách văn bản, đọc nội dung, tải tệp đính kèm và cập nhật kết quả/tiến độ xử lý chỉ đối với các văn bản thuộc phòng ban của mình hoặc các văn bản được Lãnh đạo giao xử lý đích danh, đồng thời bị chặn hoàn toàn khi truy cập các văn bản ngoài phạm vi.

**Why this priority**: Đảm bảo đúng người, đúng việc và bảo vệ tuyệt đối bí mật thông tin giữa các phòng ban cũng như các văn bản có độ mật cao.

**Independent Test**: Có thể kiểm thử độc lập bằng cách tạo hai tài khoản Chuyên viên ở hai phòng ban khác nhau và văn bản ở các mức độ mật khác nhau; xác nhận Chuyên viên chỉ xem/tải/cập nhật xử lý được văn bản thuộc phạm vi hợp lệ và nhận phản hồi từ chối truy cập khi cố truy cập trực tiếp mã định danh văn bản hoặc tệp đính kèm của phòng ban khác.

**Acceptance Scenarios**:

1. **Given** Chuyên viên thuộc Phòng Ban A đang đăng nhập, **When** mở danh sách văn bản hoặc truy cập văn bản độ mật `Thường` thuộc Phòng Ban A hoặc bất kỳ văn bản nào được giao xử lý đích danh cho mình, **Then** hệ thống cho phép xem chi tiết, tải tệp đính kèm và cập nhật ghi chú/trạng thái hoàn thành xử lý.
2. **Given** Chuyên viên thuộc Phòng Ban A, **When** tìm cách xem chi tiết hoặc tải tệp đính kèm của văn bản thuộc Phòng Ban B mà không được giao đích danh, **Then** hệ thống từ chối truy cập và ghi nhận hành vi bị chặn vào nhật ký hoạt động.
3. **Given** một văn bản có độ mật `Mật` hoặc `Tối mật` thuộc Phòng Ban A nhưng chỉ giao đích danh cho Chuyên viên X, **When** Chuyên viên Y (cùng Phòng Ban A nhưng không được giao đích danh) tìm cách xem hoặc tải tệp đính kèm, **Then** hệ thống từ chối truy cập để bảo vệ thông tin mật.
4. **Given** Chuyên viên được giao xử lý đích danh một văn bản, **When** cập nhật kết quả xử lý và đánh dấu hoàn thành, **Then** hệ thống lưu kết quả xử lý, cập nhật trạng thái văn bản khi tất cả đầu mối được giao đã hoàn thành, và ghi nhận nhật ký hoạt động.

---

### User Story 4 - Giám sát Nhật ký Hoạt động (Audit Log) và Khóa Tài khoản Bất thường (Priority: P4)

Quản trị viên theo dõi toàn bộ nhật ký hoạt động không thể sửa/xóa của hệ thống để phát hiện hành vi bất thường (như đăng nhập thất bại liên tiếp hoặc cố ý truy cập trái phép văn bản ngoài phạm vi) và thực hiện khóa tài khoản kịp thời để bảo vệ an toàn hệ thống.

**Why this priority**: Hoàn thiện vòng kiểm soát an ninh và khả năng truy vết trách nhiệm cho toàn bộ hệ thống quản lý văn bản.

**Independent Test**: Có thể kiểm thử độc lập bằng cách thực hiện một số thao tác tạo/duyệt văn bản và một số lần truy cập bị từ chối quyền, sau đó đăng nhập bằng tài khoản Quản trị viên để lọc xem đầy đủ các sự kiện trong nhật ký hoạt động, xác minh không có thao tác sửa/xóa nhật ký, và thực hiện khóa một tài khoản bất thường để kiểm tra tài khoản đó bị ngắt quyền truy cập ngay lập tức.

**Acceptance Scenarios**:

1. **Given** Quản trị viên đang đăng nhập, **When** truy cập màn hình Nhật ký Hoạt động và lọc theo khoảng thời gian, người dùng, loại hành động hoặc trạng thái từ chối quyền, **Then** hệ thống hiển thị đầy đủ các bản ghi tương ứng kèm thời gian, tác nhân, vai trò, đối tượng tác động, địa chỉ mạng và kết quả, đồng thời không cung cấp bất kỳ chức năng chỉnh sửa hay xóa bản ghi nào.
2. **Given** Quản trị viên phát hiện một tài khoản có dấu hiệu truy cập bất thường từ nhật ký hoạt động, **When** thực hiện thao tác khóa tài khoản kèm lý do, **Then** hệ thống đánh dấu tài khoản ở trạng thái bị khóa, chấm dứt ngay phiên làm việc đang hoạt động của tài khoản đó, ngăn mọi lượt đăng nhập mới và ghi nhận sự kiện khóa tài khoản vào nhật ký hoạt động.
3. **Given** Quản trị viên cần khôi phục quyền sử dụng cho một tài khoản đã bị khóa sau khi xác minh an toàn, **When** thực hiện mở khóa tài khoản, **Then** tài khoản có thể đăng nhập trở lại và sự kiện mở khóa được ghi nhận đầy đủ trong nhật ký hoạt động.
4. **Given** một tài khoản có số lần đăng nhập thất bại liên tiếp vượt ngưỡng cho phép (mặc định 5 lần), **When** thực hiện lần thử tiếp theo, **Then** hệ thống tự động khóa tạm thời đăng nhập cho tài khoản đó trong thời gian chờ cấu hình (mặc định 15 phút) và ghi nhận sự kiện khóa tự động vào nhật ký hoạt động.

---

### Edge Cases

- **Thay đổi mã định danh trên đường dẫn**: Khi người dùng cố tình thay đổi mã văn bản hoặc mã tệp đính kèm sang một mã tồn tại nhưng không thuộc quyền hạn của mình, hệ thống phải từ chối truy cập đồng nhất (không tiết lộ sự tồn tại hay tiêu đề văn bản nhạy cảm) và ghi nhận sự kiện từ chối vào nhật ký.
- **Tệp đính kèm bị giả mạo hoặc hỏng**: Khi tệp tải lên có đuôi `.pdf` hoặc `.docx` nhưng nội dung thực tế là loại tệp khác (ví dụ tệp thực thi hoặc mã kịch bản), hệ thống phải từ chối trước khi lưu; nếu tệp lưu trữ không khớp mã kiểm tra toàn vẹn khi truy xuất, hệ thống phải cảnh báo lỗi toàn vẹn và ghi nhận sự cố vào nhật ký.
- **Tài khoản bị khóa khi đang có phiên làm việc mở hoặc bị khóa tự động**: Khi Quản trị viên khóa tài khoản trong lúc người dùng đó vẫn đang giữ phiên đăng nhập hợp lệ, thao tác tiếp theo của người dùng đó phải bị từ chối ngay lập tức và buộc đăng xuất; khi tài khoản bị khóa tạm thời do đăng nhập sai liên tiếp, người dùng chỉ đăng nhập lại được sau khi hết thời gian chờ hoặc được Quản trị viên mở khóa sớm.
- **Chuyển hoặc thay đổi phòng ban của Chuyên viên**: Khi Chuyên viên được điều chuyển từ Phòng Ban A sang Phòng Ban B, quyền xem tự động các văn bản chung của Phòng Ban A phải chấm dứt; chỉ những văn bản được giao đích danh còn hiệu lực (nếu chưa thu hồi phân công) hoặc văn bản thuộc Phòng Ban B mới được truy cập.
- **Văn bản không có tệp đính kèm hoặc bị từ chối nhiều lần**: Văn bản nội bộ hoặc công văn vẫn có thể luân chuyển nếu không bắt buộc đính kèm tệp (hoặc theo cấu hình loại văn bản), và mỗi lần bị Lãnh đạo từ chối rồi Văn thư chỉnh sửa trình lại đều phải giữ nguyên toàn bộ lịch sử ý kiến chỉ đạo trước đó.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Hệ thống MUST quản lý ba loại văn bản riêng biệt: `Văn bản đến`, `Văn bản đi` và `Văn bản nội bộ`, trong đó mỗi văn bản gắn với một phòng ban chủ trì, mã số theo dõi duy nhất, trích yếu nội dung và trạng thái xử lý xuyên suốt vòng đời; riêng `Văn bản nội bộ` MUST ghi nhận thêm phòng ban nhận để phục vụ luân chuyển và theo dõi nội bộ sau khi được phê duyệt.
- **FR-002**: Hệ thống MUST phân quyền theo bốn vai trò chuẩn: Quản trị viên (`admin`), Văn thư (`clerk`), Lãnh đạo (`leader`) và Chuyên viên (`staff`), áp dụng nguyên tắc mặc định từ chối cho mọi hành động không được cấp phép tường minh.
- **FR-003**: Văn thư (`clerk`) MUST có khả năng tiếp nhận/tạo mới và theo dõi văn bản cho tất cả các phòng ban, chỉnh sửa văn bản ở trạng thái nháp hoặc bị trả lại, phân loại độ mật (`Thường`, `Mật`, `Tối mật`), gán phòng ban liên quan và gửi trình phê duyệt; đối với văn bản độ mật `Tối mật`, sau khi gửi trình duyệt, Văn thư tạo văn bản không được tải lại tệp đính kèm (trừ khi văn bản bị từ chối trả về để chỉnh sửa).
- **FR-004**: Hệ thống MUST cho phép đính kèm một hoặc nhiều tệp định dạng `PDF` hoặc `DOCX` vào văn bản; mọi tệp tải lên MUST được kiểm tra đồng thời phần mở rộng và định dạng nội dung thực tế, kiểm tra giới hạn dung lượng, lưu trữ tại vùng riêng tư không thể truy cập trực tiếp qua đường dẫn công khai, và lưu kèm mã kiểm tra toàn vẹn.
- **FR-005**: Mọi lượt xem hoặc tải xuống tệp đính kèm MUST đi qua bước kiểm tra quyền sở hữu/phạm vi truy cập của người dùng hiện tại đối với văn bản chứa tệp đó và đối chiếu tính toàn vẹn trước khi phục vụ tệp.
- **FR-006**: Lãnh đạo (`leader`) MUST xem được danh sách văn bản ở trạng thái chờ duyệt thuộc phòng ban mình phụ trách (và bị từ chối truy cập đối với văn bản của phòng ban khác) và thực hiện: (a) **Phê duyệt** kèm ý kiến chỉ đạo và tùy chọn chỉ định một hoặc nhiều Chuyên viên cụ thể thực hiện (thuộc phòng mình hoặc chuyên viên phối hợp ở phòng khác; chuyển sang `Đang xử lý` nếu có phân công, hoặc `Hoàn thành` nếu duyệt thông báo không phân công); hoặc (b) **Từ chối** kèm lý do/ý kiến chỉ đạo bắt buộc để chuyển về trạng thái `Từ chối` cho Văn thư chỉnh sửa và trình duyệt lại.
- **FR-007**: Chuyên viên (`staff`) MUST chỉ xem và xử lý được (cập nhật tiến độ, ghi chú xử lý, đánh dấu hoàn thành phần việc được giao) các văn bản độ mật `Thường` thuộc phòng ban chủ trì của mình (hoặc thuộc phòng ban nhận đối với `Văn bản nội bộ` đã được duyệt) và các văn bản được Lãnh đạo giao xử lý đích danh; khi toàn bộ Chuyên viên được giao trên một văn bản đánh dấu hoàn thành, văn bản MUST tự động chuyển sang trạng thái `Hoàn thành`. Riêng văn bản có độ mật `Mật` hoặc `Tối mật` MUST chỉ cho phép Chuyên viên được giao đích danh, Lãnh đạo phòng phụ trách văn bản đó, và Văn thư tạo văn bản (chỉ ở mức `Mật`, còn `Tối mật` bị khóa tải tệp sau khi trình duyệt) truy cập.
- **FR-008**: Hệ thống MUST bảo vệ mọi hành động xem, sửa, duyệt, giao xử lý và tải tệp bằng cơ chế kiểm tra quyền ở cấp từng bản ghi tài nguyên để ngăn chặn truy cập trái phép theo mã định danh trực tiếp.
- **FR-009**: Hệ thống MUST tự động ghi nhận Nhật ký Hoạt động (`Audit Log`) bất biến — không cho phép bất kỳ người dùng hay chức năng nào chỉnh sửa hoặc xóa — cho toàn bộ sự kiện nhạy cảm: đăng nhập thành công/thất bại, khóa tạm thời tự động do đăng nhập sai, đăng xuất, tạo/sửa/trình duyệt/phê duyệt/từ chối/giao xử lý/cập nhật kết quả văn bản, tải lên/xem/tải xuống tệp đính kèm, thay đổi vai trò/phòng ban, khóa/mở khóa tài khoản và các yêu cầu bị từ chối quyền.
- **FR-010**: Quản trị viên (`admin`) MUST xem và lọc được toàn bộ Nhật ký Hoạt động theo thời gian, người dùng, vai trò, loại hành động và kết quả, đồng thời có thể khóa hoặc mở khóa thủ công bất kỳ tài khoản người dùng nào (khi khóa tài khoản, mọi phiên đăng nhập hiện có của tài khoản đó MUST bị vô hiệu hóa ngay lập tức); ngoài ra hệ thống MUST tự động khóa tạm thời khi đăng nhập thất bại liên tiếp vượt ngưỡng (mặc định 5 lần sai, thời gian khóa mặc định 15 phút, có thể cấu hình).
- **FR-011**: Quản trị viên (`admin`) MUST quản lý được danh mục phòng ban và thông tin phân quyền tài khoản (vai trò, phòng ban trực thuộc) của người dùng trong tổ chức.

### Key Entities *(include if feature involves data)*

- **Phòng ban (Department)**: Đơn vị tổ chức trong cơ quan; có tên, mã phòng ban, trạng thái hoạt động; liên kết với người dùng trực thuộc và các văn bản phát sinh/tiếp nhận.
- **Người dùng (User)**: Tài khoản tham gia hệ thống; mang một vai trò (`admin`, `clerk`, `leader`, `staff`), thuộc một phòng ban, có trạng thái hoạt động (`Đang hoạt động` hoặc `Bị khóa` bởi Quản trị viên) kèm thông tin theo dõi đăng nhập thất bại/khóa tạm thời và lý do/thời điểm khóa khi bị vô hiệu hóa.
- **Văn bản (Document)**: Thực thể trung tâm gồm loại văn bản (`Văn bản đến`, `Văn bản đi`, `Văn bản nội bộ`), số/ký hiệu văn bản, trích yếu, độ mật (`Thường`, `Mật`, `Tối mật`), phòng ban chủ trì, phòng ban nhận (tùy chọn, dùng cho văn bản nội bộ), người tạo (Văn thư), người duyệt (Lãnh đạo), ý kiến chỉ đạo, trạng thái vòng đời (`Nháp`, `Chờ duyệt`, `Từ chối`, `Đang xử lý`, `Hoàn thành`).
- **Tệp đính kèm (Attachment)**: Tài liệu PDF hoặc DOCX gắn với một văn bản; lưu tên gốc, đường dẫn lưu trữ riêng tư, định dạng thực tế, dung lượng và mã băm kiểm tra toàn vẹn.
- **Phân công xử lý (Document Assignment)**: Liên kết giữa văn bản và chuyên viên được giao xử lý đích danh; lưu người giao, chuyên viên nhận việc, thời hạn (nếu có), trạng thái xử lý cá nhân và ghi chú kết quả xử lý.
- **Nhật ký hoạt động (Audit Log)**: Bản ghi sự kiện chỉ-thêm-mới (append-only); lưu tác nhân, vai trò tại thời điểm thao tác, hành động, loại đối tượng và mã đối tượng, thời điểm UTC, địa chỉ IP, thông tin trình duyệt/thiết bị và chi tiết ngữ cảnh thay đổi hoặc lý do từ chối.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Văn thư hoàn thành quy trình tiếp nhận/tạo mới một văn bản, gắn phòng ban, phân loại độ mật, đính kèm tệp PDF/DOCX hợp lệ và gửi chờ duyệt trong thời gian dưới 2 phút.
- **SC-002**: 100% nỗ lực xem, chỉnh sửa hoặc tải tệp đính kèm của văn bản nằm ngoài phạm vi phòng ban và không được giao đích danh (hoặc văn bản Mật/Tối mật không được phân công) bị hệ thống chặn truy cập và ghi nhận vào nhật ký hoạt động.
- **SC-003**: 100% tệp tải lên không đúng định dạng PDF/DOCX thực tế bị từ chối trước khi lưu trữ, và 100% tệp hợp lệ được lưu trong vùng riêng tư với mã kiểm tra toàn vẹn khớp khi tải xuống.
- **SC-004**: Lãnh đạo có thể lọc danh sách chờ duyệt, nhập ý kiến chỉ đạo và hoàn tất phê duyệt kèm giao chuyên viên hoặc từ chối văn bản trong thời gian dưới 1 phút cho mỗi văn bản.
- **SC-005**: 100% thao tác nhạy cảm và các lần từ chối quyền xuất hiện trong nhật ký hoạt động ngay sau khi thao tác kết thúc (trong vòng 5 giây), và 0 bản ghi nhật ký có thể bị sửa đổi hoặc xóa qua giao diện hay thao tác người dùng.
- **SC-006**: Tài khoản bị Quản trị viên khóa bị ngắt toàn bộ phiên truy cập hiện hành và bị từ chối đăng nhập mới trong vòng tối đa 5 giây kể từ khi xác nhận khóa.

## Assumptions

- Hệ thống phục vụ một cơ quan/tổ chức thống nhất có phân chia nhiều phòng ban; mỗi tài khoản người dùng trực thuộc một phòng ban chính và giữ một vai trò RBAC rõ ràng tại một thời điểm.
- Lãnh đạo (`leader`) chỉ phụ trách phê duyệt và điều phối văn bản thuộc phòng ban mình quản lý; Văn thư (`clerk`) đóng vai trò đầu mối văn thư tập trung cho toàn cơ quan nên có quyền tiếp nhận, tạo mới và theo dõi văn bản của mọi phòng ban (tuân thủ giới hạn tải tệp sau trình duyệt đối với văn bản `Tối mật`).
- Văn bản có độ mật `Thường` cho phép mọi Chuyên viên cùng phòng ban xem và theo dõi; văn bản `Mật` chỉ cho phép Chuyên viên được giao đích danh, Lãnh đạo phòng phụ trách và Văn thư tạo văn bản truy cập; văn bản `Tối mật` chỉ cho phép Chuyên viên được giao đích danh và Lãnh đạo phòng phụ trách xem/tải tệp sau khi văn bản đã trình duyệt.
- Dung lượng tệp đính kèm tối đa mặc định là 20 MB mỗi tệp (có thể điều chỉnh qua cấu hình hệ thống) và chỉ chấp nhận định dạng PDF và DOCX theo yêu cầu nghiệp vụ.
- Quản trị viên (`admin`) có toàn quyền giám sát nhật ký hoạt động, quản lý phòng ban và khóa/mở khóa tài khoản, nhưng mặc định không tự động xem nội dung tệp văn bản `Mật`/`Tối mật` nếu không tham gia quy trình xử lý văn bản.
- Ngưỡng khóa tạm thời tự động mặc định là 5 lần đăng nhập thất bại liên tiếp trong vòng 15 phút (có thể điều chỉnh qua cấu hình hệ thống); Quản trị viên có thể khóa vĩnh viễn hoặc mở khóa sớm bất kỳ tài khoản nào bất cứ lúc nào.
- Việc lưu trữ mật khẩu an toàn, bảo vệ phiên đăng nhập, phân tách cấu hình môi trường và đóng gói triển khai hạ tầng tuân thủ trực tiếp Hiến pháp dự án đã phê chuẩn.

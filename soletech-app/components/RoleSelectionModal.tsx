import { Modal, View, Text, TouchableOpacity, StyleSheet } from "react-native"
import { Ionicons } from "@expo/vector-icons"

const RoleSelectionModal = ({
  visible,
  onClose,
  onSelectRole,
}: {
  visible: boolean;
  onClose: () => void;
  onSelectRole: (role: string) => void;
}) => {
  return (
    <Modal visible={visible} transparent animationType="fade" onRequestClose={onClose}>
      <View style={styles.overlay}>
        <View style={styles.modalContent}>
          <TouchableOpacity style={styles.closeButton} onPress={onClose}>
            <Ionicons name="close" size={24} color="#4a2c2a" />
          </TouchableOpacity>

          <Text style={styles.modalTitle}>Select Your Role</Text>

          <TouchableOpacity style={styles.roleButton} onPress={() => onSelectRole("buyer")}>
            <Ionicons name="person" size={24} color="white" />
            <Text style={styles.roleButtonText}>Buyer</Text>
          </TouchableOpacity>

          <TouchableOpacity style={[styles.roleButton, styles.sellerButton]} onPress={() => onSelectRole("seller")}>
            <Ionicons name="storefront" size={24} color="white" />
            <Text style={styles.roleButtonText}>Seller</Text>
          </TouchableOpacity>
        </View>
      </View>
    </Modal>
  )
}

const styles = StyleSheet.create({
  overlay: {
    flex: 1,
    backgroundColor: "rgba(0, 0, 0, 0.5)",
    justifyContent: "center",
    alignItems: "center",
  },
  modalContent: {
    backgroundColor: "white",
    borderRadius: 15,
    padding: 25,
    width: "85%",
    maxWidth: 400,
    shadowColor: "#000",
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.3,
    shadowRadius: 8,
    elevation: 10,
  },
  closeButton: {
    alignSelf: "flex-end",
    marginBottom: 10,
  },
  modalTitle: {
    fontSize: 24,
    fontWeight: "700",
    color: "#4a2c2a",
    marginBottom: 25,
    textAlign: "center",
  },
  roleButton: {
    backgroundColor: "#e19a52",
    borderRadius: 12,
    padding: 16,
    marginBottom: 12,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 10,
  },
  sellerButton: {
    backgroundColor: "#4a2c2a",
  },
  roleButtonText: {
    color: "white",
    fontSize: 16,
    fontWeight: "700",
  },
})

export default RoleSelectionModal
